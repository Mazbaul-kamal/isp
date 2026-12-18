<?php

/*
|--------------------------------------------------------------------------
| Default Settings
|--------------------------------------------------------------------------
|
| These are the defaults for every key editable in Settings. A value saved
| in the `settings` table overrides the default. Keys use "group.name".
|
*/

return [

    // General / client branding
    'general.company_name' => env('APP_NAME', 'Mkodex ISP'),
    'general.company_name_bn' => '',
    'general.tagline' => 'বিল, লাইন আর সাপোর্ট, এক প্যানেলে',
    'general.phone' => '',
    'general.email' => '',
    'general.address' => '',
    'general.website' => '',
    'general.logo_light' => null,
    'general.logo_dark' => null,
    'general.document_header' => '',
    'general.btrc_license_type' => '',
    'general.btrc_license_number' => '',

    // Localization
    'localization.default_locale' => 'bn',
    'localization.bangla_numerals' => true,
    'localization.show_english_alongside' => true,
    'localization.date_format' => 'd M Y',

    // Modules switched off from Settings → Modules (non-toggleable modules are always on)
    'modules.disabled' => [],

    // Security
    'security.require_2fa_for_admins' => false,
    'security.admin_roles' => ['Super Admin', 'ISP Owner', 'Manager'],

    // SMS gateway
    'sms.driver' => 'log',
    'sms.sender_id' => '',
    'sms.api_key' => null,
    'sms.api_url' => '',

    // Network
    'network.demo_mode' => false,
    'network.api_timeout' => 5,

    // Billing rules (used from Phase 4)
    'subscribers.code_prefix' => 'C',
    'subscribers.connection_charge' => 1000,
    'subscribers.shift_charge' => 300,

    'billing.cycle' => 'billing_day',
    'billing.fixed_day' => 1,
    'billing.grace_days' => 3,
    'billing.invoice_prefix' => 'INV',
    'billing.receipt_prefix' => 'RCP',

    /*
    | Keys stored encrypted in the database.
    */
    '_encrypted' => ['sms.api_key'],

];
