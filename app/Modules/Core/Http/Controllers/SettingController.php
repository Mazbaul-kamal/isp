<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\SettingsRequest;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Core\Sms\SmsManager;
use App\Rules\BdPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class SettingController extends Controller
{
    public function __construct(private SettingsService $settings, private ModuleRegistry $modules) {}

    public function edit(Request $request, string $group = 'general'): View
    {
        Gate::authorize('settings.view');
        abort_unless(in_array($group, SettingsRequest::GROUPS, true), 404);

        return view('core.settings.edit', [
            'group' => $group,
            'groups' => SettingsRequest::GROUPS,
            's' => $this->settings->all(),
            'modules' => $this->modules,
            'roles' => Role::query()->orderBy('id')->pluck('name'),
            'smsDrivers' => SmsManager::DRIVERS,
        ]);
    }

    public function update(SettingsRequest $request, string $group): RedirectResponse
    {
        abort_unless(in_array($group, SettingsRequest::GROUPS, true), 404);
        $data = $request->validated();

        $values = match ($group) {
            'modules' => ['modules.disabled' => array_values(array_diff(
                array_keys($this->modules->toggleable()),
                $data['enabled'] ?? [],
            ))],
            'security' => [
                'security.require_2fa_for_admins' => (bool) ($data['require_2fa_for_admins'] ?? false),
                'security.admin_roles' => $data['admin_roles'] ?? [],
            ],
            default => collect($data)->except(['logo_light', 'logo_dark'])
                ->mapWithKeys(fn (mixed $v, string $k): array => ["{$group}.{$k}" => $v])
                ->all(),
        };

        // An empty API key field means "keep the saved key".
        if ($group === 'sms' && blank($data['api_key'] ?? null)) {
            unset($values['sms.api_key']);
        }

        if ($group === 'general') {
            foreach (['logo_light', 'logo_dark'] as $logo) {
                $file = $request->file($logo);

                if ($file instanceof UploadedFile) {
                    $old = setting("general.{$logo}");

                    if ($old) {
                        Storage::disk('public')->delete($old);
                    }

                    $values["general.{$logo}"] = $file->store('branding', 'public');
                }
            }
        }

        $this->settings->set($values);

        activity('settings')->event('updated')
            ->withProperties(['group' => $group, 'keys' => array_keys($values)])
            ->log('Settings updated');

        return redirect()->route('settings.edit', $group)->with('success', __('Settings saved.'));
    }

    public function removeLogo(string $variant): RedirectResponse
    {
        Gate::authorize('settings.update');
        abort_unless(in_array($variant, ['logo_light', 'logo_dark'], true), 404);

        $path = setting("general.{$variant}");

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        $this->settings->set(["general.{$variant}" => null]);

        return back()->with('success', __('Logo removed.'));
    }

    public function testSms(Request $request, SmsManager $sms): RedirectResponse
    {
        Gate::authorize('settings.update');

        $request->merge(['test_phone' => BdPhone::normalize($request->input('test_phone'))]);
        $data = $request->validate([
            'test_phone' => ['required', new BdPhone],
            'test_message' => ['required', 'string', 'max:480'],
        ], [], ['test_phone' => __('Mobile number'), 'test_message' => __('Message')]);

        $log = $sms->send($data['test_phone'], $data['test_message'], 'test', $request->user()?->id);

        return back()->with($log->status === 'sent' ? 'success' : 'error', $log->status === 'sent'
            ? __('Test SMS sent through :gateway.', ['gateway' => $log->gateway])
            : __('SMS failed: :reason', ['reason' => mb_substr((string) $log->response, 0, 200)]));
    }
}
