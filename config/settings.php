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

    // Subscribers and billing rules
    'subscribers.code_prefix' => 'C',
    'subscribers.connection_charge' => 1000,
    'subscribers.shift_charge' => 300,

    'billing.cycle' => 'billing_day',
    'billing.fixed_day' => 1,
    'billing.grace_days' => 3,
    'billing.invoice_prefix' => 'INV',
    'billing.receipt_prefix' => 'RCP',
    'billing.auto_disconnect' => true,
    'billing.reconnection_fee' => 0,
    'billing.reminder_days' => 1,
    'billing.sms_invoice' => true,
    'billing.sms_payment' => true,
    'billing.sms_reminder' => true,
    'billing.sms_disconnect' => true,
    'billing.sms_invoice_template' => 'প্রিয় {name}, {month} মাসের ইন্টারনেট বিল {amount}। শেষ তারিখ {due_date}। গ্রাহক আইডি {code}। - {company}',
    'billing.sms_payment_template' => 'প্রিয় {name}, আপনার {amount} পেমেন্ট গ্রহণ করা হয়েছে। রসিদ নং {receipt}। বকেয়া {due}। ধন্যবাদ - {company}',
    'billing.sms_reminder_template' => 'প্রিয় {name}, আপনার ইন্টারনেট বিল {amount} বকেয়া, শেষ তারিখ {due_date}। সংযোগ চালু রাখতে বিল পরিশোধ করুন। - {company}',
    'billing.sms_disconnect_template' => 'প্রিয় {name}, বিল বকেয়া থাকায় আপনার ইন্টারনেট সংযোগ বন্ধ করা হয়েছে। বকেয়া {amount}। পরিশোধ করলেই চালু হবে। - {company}',

    // Support tickets and outage notices
    'support.sms_created' => true,
    'support.sms_assigned' => true,
    'support.sms_resolved' => true,
    'support.sms_created_template' => 'প্রিয় {name}, আপনার অভিযোগ গ্রহণ করা হয়েছে। টিকেট নং {number}। আমরা দ্রুত সমাধানের চেষ্টা করছি। - {company}',
    'support.sms_assigned_template' => 'প্রিয় {name}, টিকেট {number} এর জন্য টেকনিশিয়ান {technician} ({technician_phone}) কে দায়িত্ব দেওয়া হয়েছে। - {company}',
    'support.sms_resolved_template' => 'প্রিয় {name}, আপনার টিকেট {number} সমাধান হয়েছে। সমস্যা থাকলে {company_phone} নম্বরে জানান। - {company}',
    'support.sms_outage_start_template' => '{zone} এলাকায় সাময়িক সমস্যা: {message} সম্ভাব্য সমাধান {until}। অসুবিধার জন্য দুঃখিত। - {company}',
    'support.sms_outage_end_template' => '{zone} এলাকার ইন্টারনেট সেবা আবার স্বাভাবিক হয়েছে। ধন্যবাদ। - {company}',

    /*
    | Self-care portal. Wallet numbers left empty are not offered to customers.
    */
    'portal.bkash_number' => '',
    'portal.nagad_number' => '',
    'portal.rocket_number' => '',
    'portal.payment_note' => '',
    'portal.package_requests' => true,
    'portal.otp_template' => 'আপনার লগইন কোড {code}। {minutes} মিনিট বৈধ। কাউকে জানাবেন না। - {company}',
    'portal.sms_package_approved' => true,
    'portal.sms_package_rejected' => true,
    'portal.sms_package_approved_template' => 'প্রিয় {name}, আপনার প্যাকেজ {package}-এ পরিবর্তন করা হয়েছে। মূল্যের পার্থক্য পরের বিলে যোগ হবে। - {company}',
    'portal.sms_package_rejected_template' => 'প্রিয় {name}, {package} প্যাকেজের অনুরোধ গ্রহণ করা যায়নি: {reason}। - {company}',

    /*
    | Keys stored encrypted in the database.
    */
    '_encrypted' => ['sms.api_key'],

];
