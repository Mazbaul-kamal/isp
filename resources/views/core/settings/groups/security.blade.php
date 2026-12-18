<x-card :title="__('Security')" :subtitle="__('Protect accounts that can change money and network settings.')">
    <x-form.switch name="require_2fa_for_admins" :label="__('Require two-factor authentication for admin roles')" :checked="(bool) old('require_2fa_for_admins', $s['security.require_2fa_for_admins'])"
        :help="__('Users in these roles must turn on 2FA before they can use the panel.')" />
    <x-form.select name="admin_roles[]" :label="__('Admin roles')" :options="$roles->mapWithKeys(fn ($r) => [$r => __($r)])->all()" :value="$s['security.admin_roles']" multiple class="mb-0" />
</x-card>
