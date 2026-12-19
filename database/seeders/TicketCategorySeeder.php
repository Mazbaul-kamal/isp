<?php

namespace Database\Seeders;

use App\Modules\Support\Models\TicketCategory;
use Illuminate\Database\Seeder;

/**
 * Common complaint types for a Bangladeshi broadband ISP. Safe to run again: existing names are kept.
 */
class TicketCategorySeeder extends Seeder
{
    /** @var list<array{0: string, 1: string, 2: int}> */
    public const DEFAULTS = [
        ['No internet', 'ইন্টারনেট নেই', 4],
        ['Slow speed', 'স্পিড কম', 24],
        ['Fiber cut', 'ফাইবার কাটা', 6],
        ['ONU / router problem', 'ওএনইউ / রাউটার সমস্যা', 12],
        ['Shifting or new line', 'শিফটিং বা নতুন লাইন', 48],
        ['Billing question', 'বিল সংক্রান্ত', 24],
        ['Other', 'অন্যান্য', 24],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $order => [$name, $nameBn, $hours]) {
            TicketCategory::query()->firstOrCreate(['name' => $name], ['name_bn' => $nameBn, 'sla_hours' => $hours, 'sort_order' => $order, 'is_active' => true]);
        }
    }
}
