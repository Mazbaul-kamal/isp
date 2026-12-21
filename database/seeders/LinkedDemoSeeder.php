<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Upazila;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Inventory\Services\InventoryService;
use App\Modules\Network\Models\Package;
use App\Modules\Network\Models\Zone;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Subscribers\Services\SubscriberService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LinkedDemoSeeder extends Seeder
{
    public function run(SubscriberService $subscribers, InventoryService $inventory): void
    {
        DB::transaction(function () use ($subscribers, $inventory): void {
            $this->call(GeoSeeder::class);

            $zones = [];
            foreach ([
                ['DHK-SAV', 'Savar', 'সাভার'],
                ['DHK-DHM', 'Dhamrai', 'ধামরাই'],
                ['DHK-KER', 'Keraniganj', 'কেরানীগঞ্জ'],
            ] as [$code, $name, $bangla]) {
                $zones[$code] = Zone::query()->firstOrCreate(['code' => $code], [
                    'name' => $name, 'name_bn' => $bangla,
                    'upazila_id' => Upazila::query()->where('name', $name)->sole()->getKey(),
                    'is_active' => true, 'description' => 'নমুনা সেবা এলাকা',
                ]);
            }

            $packages = [];
            foreach ([
                ['Home Fiber 30', 'হোম ফাইবার ৩০', 30, 650],
                ['Family Fiber 50', 'ফ্যামিলি ফাইবার ৫০', 50, 900],
                ['Office Fiber 100', 'অফিস ফাইবার ১০০', 100, 1800],
            ] as [$name, $bangla, $speed, $price]) {
                $packages[$speed] = Package::query()->firstOrCreate(['name' => $name], [
                    'name_bn' => $bangla, 'connection_type' => 'pppoe', 'download_mbps' => $speed,
                    'upload_mbps' => $speed, 'price' => $price, 'validity_days' => 30,
                    'router_profile' => "fiber-{$speed}m", 'is_active' => true, 'show_in_portal' => false,
                    'description' => 'স্থানীয় ডেমোর নমুনা প্যাকেজ',
                ]);
            }

            foreach ([
                [1, 'Nabila Karim', 'নাবিলা করিম', 'থানা রোড, সাভার', 'DHK-SAV', 30],
                [2, 'Sajid Hasan', 'সাজিদ হাসান', 'ব্যাংক কলোনি, সাভার', 'DHK-SAV', 50],
                [3, 'Rumana Akter', 'রুমানা আক্তার', 'ইসলামপুর, ধামরাই', 'DHK-DHM', 30],
                [4, 'Meghna Design Studio', 'মেঘনা ডিজাইন স্টুডিও', 'ধামরাই বাজার, ধামরাই', 'DHK-DHM', 100],
                [5, 'Arif Rahman', 'আরিফ রহমান', 'জিনজিরা, কেরানীগঞ্জ', 'DHK-KER', 50],
                [6, 'Diganta Print House', 'দিগন্ত প্রিন্ট হাউস', 'কালীগঞ্জ বাজার, কেরানীগঞ্জ', 'DHK-KER', 100],
            ] as [$number, $name, $bangla, $address, $zoneCode, $speed]) {
                $username = "demo.fiber.{$number}";
                $phone = "0170000090{$number}";
                if (Subscriber::withTrashed()->where('pppoe_username', $username)->orWhere('phone', $phone)->exists()) {
                    continue;
                }

                $zone = $zones[$zoneCode];
                $subscribers->create([
                    'name' => $name, 'name_bn' => $bangla, 'address' => $address, 'phone' => $phone,
                    'zone_id' => $zone->id, 'upazila_id' => $zone->upazila_id, 'package_id' => $packages[$speed]->id,
                    'pppoe_username' => $username, 'pppoe_password' => Str::random(20), 'billing_day' => 5,
                    'notes' => 'স্থানীয় ডেমোর কাল্পনিক গ্রাহক ও যোগাযোগ নম্বর।',
                ]);
            }

            foreach ([
                ['FTTH-DROP-2C', '2-core FTTH drop cable', '২ কোর ফাইবার ড্রপ কেবল', 'cable', 'meter', 8, 500, 100],
                ['PLC-1X8', '1×8 PLC splitter', '১×৮ পিএলসি স্প্লিটার', 'splitter', 'pcs', 380, 12, 3],
                ['SC-APC-FAST', 'SC/APC fast connector', 'এসসি/এপিসি ফাস্ট কানেক্টর', 'connector', 'pcs', 35, 80, 20],
            ] as [$sku, $name, $bangla, $category, $unit, $cost, $quantity, $threshold]) {
                $item = InventoryItem::query()->firstOrCreate(['sku' => $sku], [
                    'name' => $name, 'name_bn' => $bangla, 'category' => $category, 'unit' => $unit,
                    'track_serial' => false, 'unit_cost' => $cost, 'low_stock_level' => $threshold,
                    'is_active' => true, 'note' => 'স্থানীয় ডেমোর নমুনা মজুত',
                ]);

                if ($item->wasRecentlyCreated) {
                    $inventory->stockIn($item, $quantity, [], (string) $cost, 'opening', 'DEMO-OPENING-01');
                }
            }
        });

        $this->call(OperationsDemoSeeder::class);
    }
}
