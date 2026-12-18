@extends('layouts.app')
@section('title', __('Password & security'))

@section('content')
    <x-page-header :title="bi('Password & security')" :breadcrumbs="[__('My profile') => route('profile.edit'), __('Security') => null]" />

    <div class="row g-4">
        <div class="col-lg-6">
            <x-card :title="__('Change password')" :subtitle="__('Use a strong password you do not use anywhere else.')">
                <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form.input name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password" bag="updatePassword" />
                    <x-form.input name="password" type="password" :label="__('New password')" required autocomplete="new-password" bag="updatePassword" :help="__('At least 8 characters with letters and numbers.')" />
                    <x-form.input name="password_confirmation" type="password" :label="__('Confirm new password')" required autocomplete="new-password" bag="updatePassword" />
                    <button type="submit" class="btn btn-primary">{{ __('Change password') }}</button>
                </form>
            </x-card>
        </div>

        <div class="col-lg-6">
            <x-card :title="__('Two-factor authentication')" :subtitle="__('A code from an authenticator app (Google Authenticator, Microsoft Authenticator) is needed when you sign in.')">
                @if ($user->hasTwoFactorEnabled())
                    <div class="alert alert-success d-flex gap-2 align-items-center"><i class="bi bi-shield-check fs-5"></i>{{ __('Two-factor authentication is on.') }}</div>

                    @if (session('status') === 'recovery-codes-generated' || session('status') === 'two-factor-authentication-confirmed')
                        <p class="small text-body-secondary mb-2">{{ __('Store these recovery codes in a safe place. Each can be used once if you lose your phone.') }}</p>
                        <div class="recovery-codes mb-3">
                            @foreach ($user->recoveryCodes() as $code)
                                <div>{{ $code }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                            @csrf
                            <button type="submit" class="btn btn-white"><i class="bi bi-arrow-repeat"></i> {{ __('New recovery codes') }}</button>
                        </form>
                        <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="{{ __('Turn off two-factor authentication? Your account will be less secure.') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger">{{ __('Turn off') }}</button>
                        </form>
                    </div>
                @elseif ($user->two_factor_secret)
                    <p>{{ __('Scan this QR code with your authenticator app, then enter the 6-digit code it shows.') }}</p>
                    <div class="d-flex flex-wrap gap-4 align-items-start mb-3">
                        <div class="qr-box">{!! $user->twoFactorQrCodeSvg() !!}</div>
                        <div class="small">
                            <div class="text-body-secondary">{{ __('Or enter this key manually:') }}</div>
                            <code class="fs-6">{{ decrypt($user->two_factor_secret) }}</code>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="d-flex gap-2 align-items-start" novalidate>
                        @csrf
                        <x-form.input name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" maxlength="6" bag="confirmTwoFactorAuthentication" class="mb-0 flex-grow-1" required />
                        <button type="submit" class="btn btn-primary mt-4">{{ __('Confirm') }}</button>
                    </form>
                    <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-3">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link p-0">{{ __('Cancel setup') }}</button>
                    </form>
                @else
                    <div class="alert alert-warning d-flex gap-2 align-items-center"><i class="bi bi-shield-exclamation fs-5"></i>{{ __('Two-factor authentication is off.') }}</div>
                    <form method="POST" action="{{ route('two-factor.enable') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary"><i class="bi bi-shield-lock"></i> {{ __('Turn on 2FA') }}</button>
                    </form>
                @endif
            </x-card>
        </div>
    </div>
@endsection
