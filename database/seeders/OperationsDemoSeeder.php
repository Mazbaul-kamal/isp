<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Billing\Models\BillingRun;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\SubscriberCharge;
use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\Models\SmsLog;
use App\Modules\Core\Sms\LogGateway;
use App\Modules\Core\Sms\SmsManager;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Models\NetworkNode;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Portal\Models\PackageRequest;
use App\Modules\Resellers\Services\ResellerService;
use App\Modules\Subscribers\Models\NetworkSyncLog;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\ConnectionRequestService;
use App\Modules\Subscribers\Services\SubscriberNetworkService;
use App\Modules\Subscribers\Services\SubscriberService;
use App\Modules\Support\Models\TicketCategory;
use App\Modules\Support\Services\OutageService;
use App\Modules\Support\Services\TicketService;
use App\Support\Pdf\PdfService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

class OperationsDemoSeeder extends Seeder
{
    private const NOTE = 'স্থানীয় ডেমোর নমুনা রেকর্ড।';

    public function run(): void
    {
        if (! Role::query()->exists()) {
            $this->call(RolePermissionSeeder::class);
        }

        foreach ([
            ['Mirpur', 'মিরপুর', 'শারমিন হক', 'দুর্বল ওয়াই-ফাই সংকেত', 'Wi-Fi coverage', 'ওয়াই-ফাই কভারেজ'],
            ['Pallabi', 'পল্লবী', 'সালেহ আহমেদ', 'অপটিক্যাল লস বেশি', 'Optical signal', 'অপটিক্যাল সংকেত'],
            ['Shewrapara', 'শেওড়াপাড়া', 'নুসরাত জাহান', 'ভিডিও কলে জিটার', 'Jitter', 'জিটার'],
            ['Kazipara', 'কাজীপাড়া', 'তানভীর ইসলাম', 'সন্ধ্যায় প্যাকেট লস', 'Packet loss', 'প্যাকেট লস'],
            ['Agargaon', 'আগারগাঁও', 'ফারহানা কবির', 'নতুন রাউটার কনফিগারেশন', 'Router setup', 'রাউটার সেটআপ'],
            ['Adabor', 'আদাবর', 'মেহেদী হাসান', 'ডিএনএস রেজল্যুশনে বিলম্ব', 'DNS resolution', 'ডিএনএস সমস্যা'],
            ['Mohammadpur', 'মোহাম্মদপুর', 'সামিয়া রহমান', 'বিলের কপি প্রয়োজন', 'Invoice copy', 'বিলের কপি'],
            ['Badda', 'বাড্ডা', 'জাহিদ হোসেন', 'ঘরের ভেতরে লাইন সরানো', 'Internal cabling', 'ঘরের কেবল'],
            ['Banasree', 'বনশ্রী', 'রুবাইয়া আক্তার', 'আপলোড স্পিড যাচাই', 'Upload speed', 'আপলোড স্পিড'],
            ['Khilgaon', 'খিলগাঁও', 'আসিফ মাহমুদ', 'বারবার লিংক বিচ্ছিন্ন', 'Link flapping', 'লিংক বিচ্ছিন্নতা'],
        ] as $index => [$area, $bangla, $name, $subject, $category, $categoryBn]) {
            $number = $index + 1;
            $username = "demo.operations.{$number}";

            $invoice = DB::transaction(function () use ($number, $area, $bangla, $name, $subject, $category, $categoryBn, $username): ?Invoice {
                $existing = Subscriber::withTrashed()->where('pppoe_username', $username)->lockForUpdate()->first();
                if ($existing) {
                    return $existing->notes === self::NOTE && ! $existing->trashed()
                        ? $existing->invoices()->oldest('id')->first() : null;
                }

                $zone = Zone::query()->create(['code' => "DEMO-DHK-{$number}", 'name' => $area, 'name_bn' => $bangla, 'description' => self::NOTE]);
                $router = Router::query()->create([
                    'name' => "{$area} Demo NAS",
                    'host' => "192.0.2.{$number}",
                    'is_active' => false,
                    'zone_id' => $zone->id,
                    'notes' => self::NOTE,
                ]);
                $router->ipPools()->create([
                    'name' => "{$area} PPPoE",
                    'type' => 'dynamic',
                    'range_start' => "10.240.{$number}.2",
                    'range_end' => "10.240.{$number}.254",
                    'gateway' => "10.240.{$number}.1",
                ]);
                $node = NetworkNode::query()->create([
                    'name' => "{$area} ODB",
                    'code' => "DEMO-ODB-{$number}",
                    'type' => 'box',
                    'total_ports' => 8,
                    'zone_id' => $zone->id,
                ]);
                $speed = 20 + $number * 5;
                $package = Package::query()->create([
                    'name' => "{$area} Fiber {$speed}",
                    'name_bn' => "{$bangla} ফাইবার {$speed}",
                    'connection_type' => 'pppoe',
                    'download_mbps' => $speed,
                    'upload_mbps' => $speed,
                    'price' => 550 + 50 * $number,
                    'router_profile' => "demo-{$speed}m",
                    'show_in_portal' => false,
                    'description' => self::NOTE,
                ]);

                $pair = intdiv($number - 1, 2) + 1;
                $tech = $this->staff('Technician', $pair, $zone);
                $collector = $this->staff('Collector', $pair, $zone);
                $this->reseller($area, $package);
                $this->stock($number, $tech);

                $phone = sprintf('01700008%03d', $number);
                if (Subscriber::withTrashed()->where('phone', $phone)->exists()) {
                    throw new RuntimeException('Demo phone already belongs to another subscriber.');
                }
                $address = "বাজার রোড, {$bangla}, ঢাকা";
                $base = Package::query()->where('name', 'Home Fiber 30')->firstOrFail();
                $request = app(ConnectionRequestService::class)->create([
                    'name' => $name,
                    'phone' => $phone,
                    'address' => $address,
                    'zone_id' => $zone->id,
                    'package_id' => $base->id,
                    'technician_id' => $tech->id,
                    'notes' => self::NOTE,
                ]);
                $service = app(SubscriberService::class);
                // These are imported connections that were already active at the start of their history.
                $subscriber = new Subscriber([
                    'name' => $name, 'name_bn' => $name, 'address' => $address,
                    'zone_id' => $zone->id, 'network_node_id' => $node->id, 'port' => '1',
                    'pppoe_username' => $username, 'pppoe_password' => Str::random(32),
                    'package_id' => $base->id, 'connection_type' => $base->connection_type,
                    'connection_date' => today()->subMonth(), 'notes' => self::NOTE,
                ]);
                $subscriber->forceFill(['status' => Subscriber::STATUS_ACTIVE])->save();
                $subscriber->forceFill(['code' => $service->code($subscriber)])->saveQuietly();
                $request->forceFill([
                    'subscriber_id' => $subscriber->id,
                    'stage' => 'done',
                    'completed_at' => $subscriber->connection_date,
                    'created_at' => $subscriber->connection_date,
                ])->save();

                $service->shift($subscriber, ['address' => "কলেজ রোড, {$bangla}, ঢাকা", 'charge' => 0, 'note' => self::NOTE]);
                $change = PackageRequest::query()->create([
                    'subscriber_id' => $subscriber->id,
                    'from_package_id' => $base->id,
                    'to_package_id' => $package->id,
                    'note' => self::NOTE,
                ]);
                $service->changePackage($subscriber, $package, self::NOTE);
                $change->forceFill(['status' => 'approved', 'handled_at' => now()])->save();
                $invoice = $this->bill($subscriber, $collector, $number);
                $this->support($zone, $subscriber, $tech, $subject, $category, $categoryBn);

                $status = $number % 2 === 0 ? Subscriber::STATUS_TERMINATED : Subscriber::STATUS_SUSPENDED;
                $service->changeStatus($subscriber, $status, self::NOTE);
                $subscriber->forceFill(['router_id' => $router->id, 'phone' => $phone, 'sync_status' => 'synced', 'synced_at' => now()])->save();
                $driver = new FakeDriver('router-'.$router->id);
                if ($status === Subscriber::STATUS_TERMINATED) {
                    $action = 'remove';
                    $driver->removeAccount($username, 'pppoe');
                } else {
                    $action = 'upsert';
                    $driver->upsertAccount(app(SubscriberNetworkService::class)->account($subscriber));
                }
                NetworkSyncLog::query()->create(['subscriber_id' => $subscriber->id, 'router_id' => $router->id, 'action' => $action, 'payload' => ['username' => $username, 'service' => 'pppoe', 'demo' => true], 'status' => 'success', 'attempts' => 1]);
                $message = "নমুনা বিল {$invoice->number} পরিশোধ হয়েছে।";
                $result = (new LogGateway)->send($phone, $message);
                SmsLog::query()->create([
                    'to' => $phone,
                    'message' => $message,
                    'gateway' => 'log',
                    'status' => 'sent',
                    'purpose' => 'demo.payment',
                    'parts' => SmsManager::parts($message),
                    'response' => $result->response,
                ]);

                return $invoice;
            });

            if ($invoice) {
                $this->attachInvoice($invoice);
            }
        }
    }

    private function staff(string $role, int $pair, Zone $zone): User
    {
        $email = strtolower($role).".{$pair}@isp-demo.invalid";
        $user = User::query()->firstOrCreate(['email' => $email], ['name' => "Demo {$role} {$pair}", 'status' => User::STATUS_INACTIVE, 'password' => Str::random(48)]);
        if ($user->wasRecentlyCreated) {
            $user->assignRole($role);
        } elseif ($user->isActive() || ! $user->hasRole($role)) {
            throw new RuntimeException("Demo staff identifier already in use: {$email}");
        }
        $user->zones()->syncWithoutDetaching([$zone->id]);

        return $user;
    }

    private function reseller(string $area, Package $package): void
    {
        $service = app(ResellerService::class);
        $reseller = $service->create([
            'name' => "{$area} Broadband Partner",
            'company' => "{$area} Link",
            'auto_renew' => false,
            'commission_rate' => 0,
            'notes' => self::NOTE,
        ]);
        $service->savePrices($reseller, [$package->id => ['wholesale_price' => (float) $package->price - 100, 'retail_price' => $package->price]]);
        $service->recharge($reseller, '2500', 'cash', 'DEMO-'.$reseller->code, self::NOTE);
    }

    private function stock(int $number, User $tech): void
    {
        $names = ['Bridge ONU', 'Dual-band ONU', 'Gigabit ONU', 'Wi-Fi 6 ONU', 'CATV ONU', 'XPON ONU', 'Dual-LAN ONU', 'Four-port ONU', 'AC1200 router', 'AX1800 router'];
        $item = InventoryItem::query()->create(['name' => $names[$number - 1], 'sku' => "DEMO-CPE-{$number}", 'category' => $number > 8 ? 'router' : 'onu', 'unit' => 'pcs', 'track_serial' => true, 'note' => self::NOTE]);
        $service = app(InventoryService::class);
        $service->stockIn($item, 1, [['serial' => sprintf('DEMO-CPE-%04d', $number), 'mac' => null]], (string) (1100 + 100 * $number), 'opening', 'DEMO-CPE');
        $service->issue($item, $tech, null, 1, [$item->serials()->sole()->id], self::NOTE);
    }

    private function bill(Subscriber $subscriber, User $collector, int $number): Invoice
    {
        $date = today()->subDays($number);
        $subscriber->forceFill(['billing_day' => min($date->day, 28)])->save();
        SubscriberCharge::query()->create([
            'subscriber_id' => $subscriber->id,
            'type' => 'equipment',
            'description' => 'নমুনা প্যাচ কর্ড',
            'amount' => 100,
        ]);
        $invoice = app(BillingService::class)->generate($subscriber, $date, $date) ?? throw new RuntimeException('Demo invoice was not generated.');
        BillingRun::query()->create(['run_date' => $date, 'invoices_created' => 1, 'amount' => $invoice->total, 'trigger' => 'demo']);
        $payments = app(PaymentService::class);
        $payments->receive($subscriber, ['method' => 'cash', 'amount' => $invoice->total, 'note' => self::NOTE], 'collector', $collector);
        $payments->submit($collector, self::NOTE);

        return $invoice->refresh();
    }

    private function support(Zone $zone, Subscriber $subscriber, User $tech, string $subject, string $category, string $categoryBn): void
    {
        $type = TicketCategory::query()->firstOrCreate(['name' => $category], ['name_bn' => $categoryBn, 'sla_hours' => 12]);
        app(TicketService::class)->create([
            'subject' => $subject,
            'description' => self::NOTE,
            'subscriber_id' => $subscriber->id,
            'zone_id' => $zone->id,
            'category_id' => $type->id,
            'assigned_to' => $tech->id,
            'channel' => 'phone',
            'priority' => 'normal',
        ]);
        $outages = app(OutageService::class);
        $outage = $outages->create(['title' => $zone->name_bn.' — নমুনা ফাইবার রক্ষণাবেক্ষণ', 'message' => 'ডিস্ট্রিবিউশন বক্সের স্প্লাইস পরীক্ষা।', 'starts_at' => now()->subHours(2)->toDateTimeString(), 'expected_end_at' => now()->toDateTimeString()], [$zone->id], false);
        $outages->resolve($outage, false);
    }

    private function attachInvoice(Invoice $invoice): void
    {
        $subscriber = $invoice->subscriber;
        $filename = "demo-invoice-{$invoice->id}.pdf";
        if ($subscriber->getMedia('documents')->contains('file_name', $filename)) {
            return;
        }

        $pdf = app(PdfService::class)->make('billing.invoices.pdf', ['invoice' => $invoice, 'previousDue' => 0]);
        $subscriber->addMediaFromString($pdf->OutputBinaryData())->usingFileName($filename)->toMediaCollection('documents');
    }
}
