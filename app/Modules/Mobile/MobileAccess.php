<?php

namespace App\Modules\Mobile;

use App\Models\User;
use App\Modules\Core\Services\ModuleRegistry;

class MobileAccess
{
    /** @return list<string> */
    public static function fieldRoles(User $user): array
    {
        $modules = app(ModuleRegistry::class);
        $roles = [];
        if ($user->isActive() && $user->reseller_id === null) {
            if ($modules->isEnabled('collector') && $user->can('payments.collect')) {
                $roles[] = 'collector';
            }
            if ($modules->isEnabled('technician') && $modules->isEnabled('support') && $user->can('tickets.update')) {
                $roles[] = 'technician';
            }
        }

        return $roles;
    }

    public static function needsEnrollment(User $user): bool
    {
        return ! $user->hasTwoFactorEnabled() && setting('security.require_2fa_for_admins', false)
            && $user->hasAnyRole((array) setting('security.admin_roles', []));
    }

    public static function credentialVersion(User $user): string
    {
        return 'credentials:'.hash('sha256', $user->getAuthPassword().'|'.$user->two_factor_secret.'|'.$user->two_factor_confirmed_at);
    }
}
