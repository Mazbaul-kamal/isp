<?php

namespace App\Modules\Subscribers\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Blank import sheet with the expected headings and one example row.
 */
class SubscriberTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public const HEADINGS = [
        'name', 'name_bn', 'phone', 'alt_phone', 'nid', 'address', 'zone', 'package', 'router',
        'pppoe_username', 'pppoe_password', 'static_ip', 'onu_mac', 'connection_date', 'expires_at', 'billing_day', 'status',
    ];

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return self::HEADINGS;
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [[
            'Abdur Rahim', 'আব্দুর রহিম', '01711000001', '', '1234567890', 'House 12, Sherpur Bazar', 'SHR', 'Home 20 Mbps', 'Sherpur POP CCR',
            'rahim', '123456', '', '', '2026-01-15', '2027-01-14', '15', 'active',
        ]];
    }
}
