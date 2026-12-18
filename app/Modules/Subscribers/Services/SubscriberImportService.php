<?php

namespace App\Modules\Subscribers\Services;

use App\Modules\Network\Data\NetworkAccount;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Network\Services\NetworkManager;
use App\Modules\Subscribers\Imports\SubscriberRowsImport;
use App\Modules\Subscribers\Models\Subscriber;
use App\Rules\BdPhone;
use App\Support\Format;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class SubscriberImportService
{
    public const MAX_ROWS = 5000;

    public function __construct(
        private SubscriberService $subscribers,
        private SubscriberNetworkService $network,
        private NetworkManager $routers,
    ) {}

    /**
     * Import an Excel/CSV sheet. Valid rows are saved; invalid rows are reported with their line number.
     *
     * @return array{created: int, errors: array<int, list<string>>}
     */
    public function importFile(UploadedFile $file, bool $pushToRouter): array
    {
        $reader = new SubscriberRowsImport;
        Excel::import($reader, $file);

        $zones = Zone::query()->get();
        $packages = Package::query()->get();
        $routers = Router::query()->get();
        $created = 0;
        $errors = [];
        $seen = [];

        foreach ($reader->rows->take(self::MAX_ROWS) as $index => $row) {
            $line = $index + 2;
            $row = $row->map(fn (mixed $v): mixed => is_string($v) ? trim(Format::toAsciiDigits($v)) : $v);

            if ($row->filter(fn (mixed $v): bool => filled($v))->isEmpty()) {
                continue;
            }

            $data = $this->mapRow($row, $zones, $packages, $routers);
            $validator = Validator::make($data, $this->rules($data), [
                'zone_id.required' => __('Zone not found. Use the zone code or name.'),
                'package_id.required' => __('Package not found. Use the package name.'),
            ]);
            $key = $data['router_id'].'|'.$data['pppoe_username'];

            if ($data['pppoe_username'] && isset($seen[$key])) {
                $validator->after(fn ($v) => $v->errors()->add('pppoe_username', __('Same PPPoE username as line :line.', ['line' => $seen[$key]])));
            }

            if ($validator->fails()) {
                $errors[$line] = $validator->errors()->all();

                continue;
            }

            $seen[$key] = $line;
            DB::transaction(function () use ($data, $pushToRouter): void {
                $status = $data['status'];
                unset($data['status']);
                $subscriber = $this->subscribers->create($data);
                $subscriber->forceFill(['status' => $status])->saveQuietly();
                $this->subscribers->logStatus($subscriber, Subscriber::STATUS_PENDING, $status, __('Imported from file'));

                if ($pushToRouter) {
                    $this->network->push($subscriber);
                }
            });
            $created++;
        }

        return ['created' => $created, 'errors' => $errors];
    }

    /**
     * Accounts on a router, marked when they are already in Mkodex, with the package that uses their profile.
     *
     * @return list<array{account: NetworkAccount, exists: bool, package_id: int|null}>
     */
    public function routerAccounts(Router $router, string $service): array
    {
        $accounts = $this->routers->driver($router)->accounts($service);
        $existing = Subscriber::query()->where('router_id', $router->id)->pluck('pppoe_username')->map(fn ($u) => Str::lower((string) $u))->flip();
        $packages = Package::query()->whereNotNull('router_profile')->pluck('id', 'router_profile');

        return array_map(fn (NetworkAccount $a): array => [
            'account' => $a,
            'exists' => $existing->has(Str::lower($a->username)),
            'package_id' => $packages[$a->profile] ?? null,
        ], $accounts);
    }

    /**
     * Create subscribers from router accounts. They are already on the router, so nothing is pushed.
     *
     * @param  list<string>  $usernames
     */
    public function importFromRouter(Router $router, string $service, array $usernames, int $zoneId, ?int $fallbackPackageId): int
    {
        $wanted = array_flip(array_map(Str::lower(...), $usernames));
        $created = 0;

        foreach ($this->routerAccounts($router, $service) as $row) {
            $account = $row['account'];
            $packageId = $row['package_id'] ?? $fallbackPackageId;

            if ($row['exists'] || ! isset($wanted[Str::lower($account->username)]) || $packageId === null) {
                continue;
            }

            DB::transaction(function () use ($account, $router, $zoneId, $packageId, $service): void {
                $package = Package::query()->find($packageId);
                $name = trim(preg_replace('/^[A-Z]*\d+\s+/', '', $account->comment) ?? '') ?: $account->username;

                $subscriber = $this->subscribers->create([
                    'name' => Str::limit($name, 120, ''),
                    'zone_id' => $zoneId,
                    'router_id' => $router->id,
                    'package_id' => $packageId,
                    'pppoe_username' => $account->username,
                    'pppoe_password' => $account->password ?: $this->subscribers->suggestPassword(),
                    'static_ip' => $service === 'static' ? $account->remoteAddress : null,
                    'connection_date' => Carbon::today(),
                    'billing_day' => min(28, Carbon::today()->day),
                    'expires_at' => Carbon::today()->addDays($package->validity_days ?? 30),
                ]);

                $status = $account->disabled ? Subscriber::STATUS_SUSPENDED : Subscriber::STATUS_ACTIVE;
                $subscriber->forceFill(['status' => $status, 'sync_status' => 'synced', 'synced_at' => now()])->saveQuietly();
                $this->subscribers->logStatus($subscriber, Subscriber::STATUS_PENDING, $status, __('Imported from router :name', ['name' => $router->name]));
            });
            $created++;
        }

        return $created;
    }

    /**
     * @param  Collection<string, mixed>  $row
     * @param  Collection<int, Zone>  $zones
     * @param  Collection<int, Package>  $packages
     * @param  Collection<int, Router>  $routers
     * @return array<string, mixed>
     */
    private function mapRow(Collection $row, Collection $zones, Collection $packages, Collection $routers): array
    {
        $find = function (Collection $items, mixed $value, array $fields): ?int {
            $value = Str::lower(trim((string) $value));

            if ($value === '') {
                return null;
            }

            $match = $items->first(fn ($item) => collect($fields)->contains(fn ($f) => Str::lower((string) $item->{$f}) === $value));

            return $match?->id;
        };

        $package = $packages->firstWhere('id', $find($packages, $row->get('package'), ['name', 'name_bn', 'router_profile']));

        return [
            'name' => (string) $row->get('name'),
            'name_bn' => $row->get('name_bn') ?: null,
            'phone' => BdPhone::normalize((string) $row->get('phone')),
            'alt_phone' => BdPhone::normalize((string) $row->get('alt_phone')),
            'nid' => $row->get('nid') ? (string) $row->get('nid') : null,
            'address' => (string) $row->get('address'),
            'zone_id' => $find($zones, $row->get('zone'), ['code', 'name', 'name_bn']),
            'package_id' => $package?->id,
            'connection_type' => $package->connection_type ?? 'pppoe',
            'router_id' => $find($routers, $row->get('router'), ['name', 'host']),
            'pppoe_username' => $row->get('pppoe_username') ? Str::lower((string) $row->get('pppoe_username')) : null,
            'pppoe_password' => $row->get('pppoe_password') ? (string) $row->get('pppoe_password') : null,
            'static_ip' => $row->get('static_ip') ?: null,
            'onu_mac' => $row->get('onu_mac') ? strtoupper((string) $row->get('onu_mac')) : null,
            'connection_date' => $this->date($row->get('connection_date')),
            'expires_at' => $this->date($row->get('expires_at')),
            'billing_day' => $row->get('billing_day') ? (int) $row->get('billing_day') : null,
            'status' => Str::lower((string) ($row->get('status') ?: 'active')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function rules(array $data): array
    {
        $static = $data['connection_type'] === 'static';

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', new BdPhone],
            'alt_phone' => ['nullable', new BdPhone],
            'nid' => ['nullable', 'regex:/^(\d{10}|\d{13}|\d{17})$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'zone_id' => ['required'],
            'package_id' => ['required'],
            'router_id' => ['nullable'],
            'pppoe_username' => [Rule::requiredIf(! $static), 'nullable', 'regex:/^[A-Za-z0-9._@-]+$/', 'max:64',
                Rule::unique('subscribers')->where('router_id', $data['router_id'])->whereNull('deleted_at')],
            'static_ip' => [Rule::requiredIf($static), 'nullable', 'ipv4', Rule::unique('subscribers')->whereNull('deleted_at')],
            'onu_mac' => ['nullable', 'regex:/^([0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}$/'],
            'connection_date' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'billing_day' => ['nullable', 'integer', 'between:1,28'],
            'status' => ['required', Rule::in([Subscriber::STATUS_ACTIVE, Subscriber::STATUS_PENDING, Subscriber::STATUS_SUSPENDED, Subscriber::STATUS_EXPIRED])],
        ];
    }

    private function date(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return is_numeric($value)
                ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString()
                : Carbon::parse((string) $value)->toDateString();
        } catch (Throwable) {
            return (string) $value;
        }
    }
}
