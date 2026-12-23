<?php

namespace App\Providers;

use App\Models\User;
use App\Modules\Accounts\Services\BookkeepingService;
use App\Modules\Billing\Events\InvoiceGenerated;
use App\Modules\Billing\Events\PaymentVerified;
use App\Modules\Billing\Events\PaymentVoided;
use App\Modules\Billing\Listeners\BillOnActivation;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\Policies\UserPolicy;
use App\Modules\Core\Services\ModuleRegistry;
use App\Modules\Core\Services\SettingsService;
use App\Modules\Mobile\Services\CustomerPush;
use App\Modules\Reports\Events\DashboardChanged;
use App\Modules\Resellers\Listeners\ResellerBillingListener;
use App\Modules\Resellers\Models\ResellerTransaction;
use App\Modules\Subscribers\Events\SubscriberStatusChanged;
use App\Modules\Subscribers\Models\Subscriber;
use App\Modules\Support\Models\Ticket;
use App\Support\DemoAccess;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(ModuleRegistry::class);

        // Public demo logins cannot change settings, roles or staff accounts. Registered here, before
        // the permission package boots, because the first check to answer wins.
        $this->callAfterResolving(GateContract::class, function (GateContract $gate): void {
            $gate->before(fn (User $user, string $ability): ?bool => DemoAccess::blocks($user, $ability) ? false : null);
        });
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Paginator::useBootstrapFive();

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        Gate::policy(User::class, UserPolicy::class);

        User::updating(fn (User $user) => DemoAccess::protectCredentials($user));

        // Super Admin (Mkodex) passes every permission check.
        Gate::before(fn (User $user): ?bool => $user->hasRole('Super Admin') ? true : null);

        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill([
                    'last_login_at' => now(),
                    'last_login_ip' => request()->ip(),
                ])->saveQuietly();

                activity('auth')->causedBy($event->user)->performedOn($event->user)->event('login')->log('Logged in');
            }
        });

        // "nobody" guard: portal pages switch the default guard to it, so services that record
        // auth()->id() as the acting staff member store null when a customer acts.
        Auth::viaRequest('nobody', fn (): null => null);

        Event::listen(SubscriberStatusChanged::class, BillOnActivation::class);
        Event::listen(InvoiceGenerated::class, [ResellerBillingListener::class, 'invoiceGenerated']);
        Event::listen(PaymentVerified::class, [ResellerBillingListener::class, 'paymentVerified']);
        Event::listen(PaymentVoided::class, [ResellerBillingListener::class, 'paymentVoided']);

        Event::listen(PaymentVerified::class, fn (PaymentVerified $event) => CustomerPush::notify(Subscriber::query()->whereKey($event->payment->subscriber_id), 'payment_verified'));
        Event::listen(PaymentVerified::class, [BookkeepingService::class, 'verified']);
        Event::listen(PaymentVoided::class, [BookkeepingService::class, 'voided']);
        ResellerTransaction::created(fn (ResellerTransaction $transaction) => app(BookkeepingService::class)->recharge($transaction));

        Horizon::auth(fn (Request $request): bool => $request->user()?->hasRole('Super Admin') === true);
        if (config('queue.default') !== 'redis') {
            DevCommands::except('horizon');
        }

        if (config('broadcasting.default') === 'reverb') {
            DevCommands::artisan('reverb:start', 'reverb');
        }
        foreach ([Invoice::class, Payment::class,
            Subscriber::class, Ticket::class] as $model) {
            $model::saved([DashboardChanged::class, 'notify']);
            $model::deleted([DashboardChanged::class, 'notify']);
        }
        Event::listen(SubscriberStatusChanged::class, [DashboardChanged::class, 'notify']);

        Route::pattern('locale', 'bn|en');

        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            $view->with('navigation', app(ModuleRegistry::class)->navigationFor($user instanceof User ? $user : null));
        });
    }
}
