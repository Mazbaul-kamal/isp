<?php

namespace App\Modules\Core\Http\Requests;

use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Core\Sms\SmsManager;
use App\Rules\BdPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class SettingsRequest extends FormRequest
{
    public const GROUPS = ['general', 'localization', 'modules', 'security', 'sms', 'subscribers', 'billing', 'support', 'portal', 'network'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('settings.update');
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('group') === 'portal') {
            foreach (['bkash_number', 'nagad_number', 'rocket_number'] as $wallet) {
                $this->merge([$wallet => BdPhone::normalize($this->input($wallet)) ?? '']);
            }
        }

        if ($this->route('group') === 'general' && $this->filled('phone')) {
            $this->merge(['phone' => BdPhone::normalize($this->input('phone'))]);
        }

        $flags = ['bangla_numerals', 'show_english_alongside', 'require_2fa_for_admins', 'demo_mode', 'auto_disconnect', 'sms_invoice', 'sms_payment', 'sms_reminder', 'sms_disconnect', 'sms_created', 'sms_assigned', 'sms_resolved', 'package_requests', 'sms_package_approved', 'sms_package_rejected'];

        foreach ($flags as $flag) {
            if ($this->has($flag) || in_array($this->route('group'), ['localization', 'security', 'network', 'billing', 'support', 'portal'], true)) {
                $this->merge([$flag => $this->boolean($flag)]);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return match ($this->route('group')) {
            'general' => [
                'company_name' => ['required', 'string', 'max:120'],
                'company_name_bn' => ['nullable', 'string', 'max:120'],
                'tagline' => ['nullable', 'string', 'max:160'],
                'phone' => ['nullable', new BdPhone],
                'email' => ['nullable', 'email', 'max:120'],
                'website' => ['nullable', 'url', 'max:160'],
                'address' => ['nullable', 'string', 'max:500'],
                'document_header' => ['nullable', 'string', 'max:500'],
                'btrc_license_type' => ['nullable', 'string', 'max:60'],
                'btrc_license_number' => ['nullable', 'string', 'max:60'],
                'logo_light' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024'],
                'logo_dark' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:1024'],
            ],
            'localization' => [
                'default_locale' => ['required', Rule::in(config('app.supported_locales'))],
                'bangla_numerals' => ['boolean'],
                'show_english_alongside' => ['boolean'],
                'date_format' => ['required', Rule::in(['d M Y', 'd/m/Y', 'd-m-Y', 'Y-m-d'])],
            ],
            'modules' => [
                'enabled' => ['array'],
                'enabled.*' => ['string', Rule::in(array_keys(app(ModuleRegistry::class)->toggleable()))],
            ],
            'security' => [
                'require_2fa_for_admins' => ['boolean'],
                'admin_roles' => ['array'],
                'admin_roles.*' => ['string', Rule::in(Role::query()->pluck('name')->all())],
            ],
            'sms' => [
                'driver' => ['required', Rule::in(array_keys(SmsManager::DRIVERS))],
                'sender_id' => ['nullable', 'required_unless:driver,log', 'string', 'max:30'],
                'api_key' => ['nullable', 'string', 'max:255'],
                'api_url' => ['nullable', $this->input('api_url') === setting('sms.api_url') ? 'url' : 'url:https', 'max:255'],
            ],
            'billing' => [
                'cycle' => ['required', Rule::in(['billing_day', 'fixed_date'])],
                'fixed_day' => ['required', 'integer', 'between:1,28'],
                'grace_days' => ['required', 'integer', 'between:0,30'],
                'invoice_prefix' => ['required', 'alpha_dash', 'max:10'],
                'receipt_prefix' => ['required', 'alpha_dash', 'max:10'],
                'auto_disconnect' => ['boolean'],
                'reconnection_fee' => ['required', 'numeric', 'min:0', 'max:99999'],
                'reminder_days' => ['required', 'integer', 'between:0,15'],
                'sms_invoice' => ['boolean'],
                'sms_payment' => ['boolean'],
                'sms_reminder' => ['boolean'],
                'sms_disconnect' => ['boolean'],
                'sms_invoice_template' => ['required', 'string', 'max:480'],
                'sms_payment_template' => ['required', 'string', 'max:480'],
                'sms_reminder_template' => ['required', 'string', 'max:480'],
                'sms_disconnect_template' => ['required', 'string', 'max:480'],
            ],
            'support' => [
                'sms_created' => ['boolean'],
                'sms_assigned' => ['boolean'],
                'sms_resolved' => ['boolean'],
                'sms_created_template' => ['required', 'string', 'max:480'],
                'sms_assigned_template' => ['required', 'string', 'max:480'],
                'sms_resolved_template' => ['required', 'string', 'max:480'],
                'sms_outage_start_template' => ['required', 'string', 'max:480'],
                'sms_outage_end_template' => ['required', 'string', 'max:480'],
            ],
            'portal' => [
                'bkash_number' => ['nullable', new BdPhone],
                'nagad_number' => ['nullable', new BdPhone],
                'rocket_number' => ['nullable', 'string', 'regex:/^01[3-9]\d{8}\d?$/'],
                'payment_note' => ['nullable', 'string', 'max:300'],
                'package_requests' => ['boolean'],
                'otp_template' => ['required', 'string', 'max:300', 'regex:/\{code\}/'],
                'sms_package_approved' => ['boolean'],
                'sms_package_rejected' => ['boolean'],
                'sms_package_approved_template' => ['required', 'string', 'max:480'],
                'sms_package_rejected_template' => ['required', 'string', 'max:480'],
            ],
            'subscribers' => [
                'code_prefix' => ['required', 'alpha_dash', 'max:8'],
                'connection_charge' => ['required', 'numeric', 'min:0', 'max:999999'],
                'shift_charge' => ['required', 'numeric', 'min:0', 'max:999999'],
            ],
            'network' => [
                'demo_mode' => ['boolean'],
                'api_timeout' => ['required', 'integer', 'between:2,30'],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['otp_template.regex' => __('The sign-in SMS must contain {code}.')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_name' => __('Company name'),
            'phone' => __('Mobile number'),
            'sender_id' => __('Sender ID'),
            'api_key' => __('API key'),
            'grace_days' => __('Grace days'),
            'fixed_day' => __('Billing date'),
            'api_timeout' => __('Router API timeout'),
            'code_prefix' => __('Subscriber ID prefix'),
            'connection_charge' => __('Default connection charge'),
            'shift_charge' => __('Default shifting charge'),
            'reconnection_fee' => __('Reconnection fee'),
            'reminder_days' => __('Reminder days before due date'),
            'sms_invoice_template' => __('New bill SMS'),
            'sms_payment_template' => __('Payment received SMS'),
            'sms_reminder_template' => __('Due reminder SMS'),
            'sms_disconnect_template' => __('Disconnection SMS'),
            'sms_created_template' => __('Ticket received SMS'),
            'sms_assigned_template' => __('Technician assigned SMS'),
            'sms_resolved_template' => __('Ticket resolved SMS'),
            'sms_outage_start_template' => __('Outage notice SMS'),
            'sms_outage_end_template' => __('Service restored SMS'),
            'bkash_number' => __('bKash number'),
            'nagad_number' => __('Nagad number'),
            'rocket_number' => __('Rocket number'),
            'otp_template' => __('Sign-in code SMS'),
            'sms_package_approved_template' => __('Package approved SMS'),
            'sms_package_rejected_template' => __('Package rejected SMS'),
        ];
    }
}
