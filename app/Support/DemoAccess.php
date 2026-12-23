<?php

namespace App\Support;

use App\Models\User;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Subscribers\Models\Subscriber;
use Illuminate\Validation\ValidationException;

/**
 * One-click demo logins for a public presentation site (DEMO_LOGIN=true).
 *
 * The demo password is public, so demo staff cannot change settings, roles or staff accounts,
 * and cannot change their own credentials. The Super Admin login is never offered.
 */
class DemoAccess
{
    public const EMAIL_DOMAIN = '@skylink.example';

    public const SUBSCRIBER_PREFIX = 'SKY';

    /** Role => [description, icon]. */
    private const CARDS = [
        'ISP Owner' => ['Full view of the business', 'shield-lock'],
        'Manager' => ['Daily operations and reports', 'person-badge'],
        'Billing Officer' => ['Bills, payments and dues', 'calculator'],
        'Collector' => ['Field collection and receipts', 'wallet2'],
        'Technician' => ['Connections, repairs and stock', 'tools'],
        'Support Agent' => ['Complaints and customer service', 'headset'],
        'Reseller' => ['Own customers and balance', 'shop'],
    ];

    private const BLOCKED_ABILITIES = ['settings.update', 'roles.manage', 'users.create', 'users.update', 'users.delete'];

    private const LOCKED_ATTRIBUTES = ['email', 'phone', 'password', 'status', 'two_factor_secret', 'two_factor_confirmed_at'];

    public static function enabled(): bool
    {
        return (bool) config('app.demo_login') && self::password() !== '';
    }

    public static function password(): string
    {
        return (string) config('app.demo_staff_password');
    }

    /**
     * Staff cards whose demo account exists and is active.
     *
     * @return list<array{role: string, description: string, icon: string, email: string}>
     */
    public static function staffCards(): array
    {
        if (! self::enabled()) {
            return [];
        }

        $cards = [];
        foreach (self::CARDS as $role => [$description, $icon]) {
            $cards[] = ['role' => $role, 'description' => $description, 'icon' => $icon, 'email' => self::email($role)];
        }
        $available = User::query()->active()->whereIn('email', array_column($cards, 'email'))->pluck('email')->all();

        return array_values(array_filter($cards, fn (array $card): bool => in_array($card['email'], $available, true)));
    }

    /**
     * Everything the sign-in page needs to draw the cards: staff first, then the sample customer.
     *
     * @return list<array{role: string, description: string, icon: string, login: string, note: string, action: string, fields: array<string, string>}>
     */
    public static function cards(): array
    {
        $cards = array_map(fn (array $card): array => [
            'role' => $card['role'], 'description' => $card['description'], 'icon' => $card['icon'],
            'login' => $card['email'], 'note' => __('Password').': '.self::password(),
            'action' => route('login'), 'fields' => ['login' => $card['email'], 'password' => self::password()],
        ], self::staffCards());

        $customer = self::customer();
        if ($customer !== null) {
            $cards[] = [
                'role' => 'Customer', 'description' => 'Self-care portal (mobile)', 'icon' => 'phone',
                'login' => (string) $customer->phone, 'note' => __('No code needed'),
                'action' => route('portal.demo'), 'fields' => [],
            ];
        }

        return $cards;
    }

    /**
     * The sample customer opened by the self-care card.
     */
    public static function customer(): ?Subscriber
    {
        if (! self::enabled() || ! app(ModuleRegistry::class)->isEnabled('portal')) {
            return null;
        }

        return Subscriber::query()->where('code', 'like', self::SUBSCRIBER_PREFIX.'%')
            ->where('status', Subscriber::STATUS_ACTIVE)->whereNull('reseller_id')->orderBy('id')->first();
    }

    public static function email(string $role): string
    {
        return str($role)->slug().self::EMAIL_DOMAIN;
    }

    public static function isDemoUser(User $user): bool
    {
        return self::enabled() && str_ends_with((string) $user->getOriginal('email'), self::EMAIL_DOMAIN);
    }

    public static function blocks(User $user, string $ability): bool
    {
        return in_array($ability, self::BLOCKED_ABILITIES, true) && self::isDemoUser($user);
    }

    /**
     * Keep the shared demo logins working for the next visitor.
     */
    public static function protectCredentials(User $user): void
    {
        if ($user->isDirty(self::LOCKED_ATTRIBUTES) && self::isDemoUser($user)) {
            throw ValidationException::withMessages(['email' => __('Login details of a demo account cannot be changed.')]);
        }
    }
}
