<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Network\Drivers\FakeDriver;
use App\Modules\Network\Jobs\SampleSessions;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Router;
use App\Modules\Network\Models\Zone;
use App\Modules\Network\Services\NetworkManager;
use App\Modules\Resellers\Models\Reseller;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberNetworkService;
use App\Modules\Support\Models\Ticket;
use App\Modules\Support\Models\TicketCategory;
use App\Support\DemoAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(SettingsService $settings, SkyLinkHistorySeeder $history, InventoryService $inventory): void
    {
        DB::transaction(function () use ($settings, $history, $inventory): void {
            if (Setting::query()->where('key', 'demo.sky_link_seeded')->exists()) {
                return;
            }
            foreach (['subscribers', 'routers', 'packages', 'zones', 'resellers', 'inventory_items', 'transactions', 'tickets'] as $table) {
                if (DB::table($table)->exists()) {
                    throw new RuntimeException('Run the Sky Link presentation seed in a separate, empty business database.');
                }
            }
            $this->call([GeoSeeder::class, RolePermissionSeeder::class, TicketCategorySeeder::class]);
            $settings->set(['general.company_name' => 'Sky Link Broadband', 'general.company_name_bn' => 'স্কাই লিংক ব্রডব্যান্ড',
                'general.logo_light' => 'branding/sky-link-demo.svg', 'network.demo_mode' => true, 'sms.driver' => 'log']);
            $zones = [];
            foreach (['Satmatha' => 'সাতমাথা', 'Jaleshwaritola' => 'জলেশ্বরীতলা', 'Thanthania' => 'ঠনঠনিয়া', 'Chelopara' => 'চেলোপাড়া', 'Nawdapara' => 'নওদাপাড়া', 'Matidali' => 'মাটিডালি', 'Colony' => 'কলোনি', 'Banani' => 'বনানী'] as $name => $bn) {
                $zones[] = Zone::create(['name' => $name, 'name_bn' => $bn, 'code' => 'SKY-Z'.(count($zones) + 1), 'description' => 'Bogura Sadar']);
            }
            $routers = [];
            for ($i = 1; $i <= 3; $i++) {
                $routers[] = Router::create(['name' => "Bogura POP $i", 'identity' => "SKY-POP-$i", 'zone_id' => $zones[$i - 1]->id,
                    'host' => "192.0.2.$i", 'driver' => 'mikrotik', 'is_active' => true, 'expired_profile' => 'expired']);
            }
            $packages = [];
            foreach ([5 => 350, 10 => 450, 15 => 525, 20 => 600, 30 => 750, 50 => 1000, 100 => 1500] as $speed => $price) {
                $packages[] = Package::create(['name' => "Sky Fiber $speed", 'name_bn' => 'স্কাই ফাইবার '.$speed, 'download_mbps' => $speed, 'upload_mbps' => $speed,
                    'price' => $price, 'router_profile' => $speed.'Mbps', 'validity_days' => 30]);
            }
            $resellers = [];
            foreach (['North Bogura', 'City Fiber', 'South Bogura'] as $i => $name) {
                $resellers[] = Reseller::create(['code' => 'SKY-R'.($i + 1), 'name' => $name, 'company' => $name, 'commission_rate' => 8, 'auto_renew' => false]);
            }
            $staff = [];
            $password = config('app.demo_staff_password') ?: Str::password(24);
            foreach (array_keys(RolePermissionSeeder::ROLE_DEFAULTS) as $role) {
                $user = User::create(['name' => 'Sky Link '.$role, 'email' => Str::slug($role).'@skylink.example', 'password' => $role === 'Super Admin' && DemoAccess::enabled() ? Str::password(32) : $password, 'status' => 'active']);
                if ($role === 'Reseller') {
                    $user->forceFill(['reseller_id' => $resellers[0]->id])->save();
                }
                $user->assignRole($role);
                $staff[$role] = $user;
            }
            $history->populate($zones, $routers, $packages, $resellers, $staff['Collector']);
            $history->resellerStatements();
            foreach (array_keys(Ticket::STATUSES) as $i => $status) {
                $subscriber = Subscriber::query()->orderBy('id')->skip($i)->firstOrFail();
                $opened = now()->subDays($i + 1);
                $ticket = new Ticket(['subscriber_id' => $subscriber->id, 'zone_id' => $subscriber->zone_id, 'category_id' => TicketCategory::query()->firstOrFail()->id,
                    'subject' => ['Slow evening speed', 'ONU power issue', 'Fiber repair', 'Line relocation', 'Wi-Fi setup', 'Connection restored'][$i],
                    'channel' => 'phone', 'priority' => 'normal']);
                $ticket->forceFill(['number' => 'SKY-T'.($i + 1), 'status' => $status, 'sla_due_at' => $opened->copy()->addHours(12),
                    'created_at' => $opened, 'created_by' => $staff['Support Agent']->id, 'assigned_to' => $i ? $staff['Technician']->id : null,
                    'resolved_at' => $i >= 4 ? $opened->copy()->addHours(6) : null, 'closed_at' => $status === 'closed' ? $opened->copy()->addHours(8) : null])->save();
            }
            foreach ([['Fiber drop cable', 'cable', 'meter', 1200, 7], ['Optical network unit', 'onu', 'pcs', 85, 950], ['PLC splitter', 'splitter', 'pcs', 36, 380]] as [$name,$category,$unit,$qty,$cost]) {
                $item = InventoryItem::create(['name' => $name, 'category' => $category, 'unit' => $unit, 'unit_cost' => $cost, 'is_active' => true]);
                $inventory->stockIn($item, $qty, [], (string) $cost, 'opening', 'SKY-OPENING');
            }
            $settings->set(['demo.sky_link_seeded' => true]);
        });

        Storage::disk('public')->put('branding/sky-link-demo.svg', file_get_contents(resource_path('demo/sky-link.svg')));
        $network = app(NetworkManager::class);
        foreach (Router::query()->where('name', 'like', 'Bogura POP %')->get() as $router) {
            $driver = $network->driver($router);
            if ($driver instanceof FakeDriver) {
                $accounts = Subscriber::query()->where('router_id', $router->id)->with(['router', 'package'])->get()
                    ->map(fn (Subscriber $sub) => app(SubscriberNetworkService::class)->account($sub))->all();
                $driver->seed($accounts);
                (new SampleSessions($router->id))->handle($network);
            }
        }
    }
}
