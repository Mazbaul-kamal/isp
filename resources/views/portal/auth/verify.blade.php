@extends('layouts.portal', ['guest' => true])
@section('title', __('Enter code'))
@section('back', route('portal.login'))

@section('content')
    <div class="card mt-3">
        <div class="card-body p-4">
            <h1 class="h4 mb-1">{{ __('Enter the code') }}</h1>
            <p class="text-body-secondary mb-4">{{ __('Sent by SMS for :login. It is valid for :minutes minutes.', ['login' => $login, 'minutes' => \App\Support\Format::number(\App\Modules\Portal\Services\PortalOtpService::TTL_MINUTES)]) }}</p>
            <form method="POST" action="{{ route('portal.verify.check') }}" novalidate>
                @csrf
                <div class="mb-4">
                    <label for="f-code" class="form-label">{{ __('6-digit code') }}</label>
                    <input type="text" name="code" id="f-code" required autofocus autocomplete="one-time-code" inputmode="numeric" maxlength="6" pattern="[0-9০-৯]*"
                        class="form-control form-control-lg portal-otp @error('code') is-invalid @enderror" @error('code') aria-invalid="true" aria-describedby="f-code-error" @enderror>
                    @error('code')<div class="invalid-feedback" id="f-code-error">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Sign in') }}</button>
            </form>
            <form method="POST" action="{{ route('portal.login.send') }}" class="text-center mt-3">
                @csrf
                <input type="hidden" name="login" value="{{ $login }}">
                <button type="submit" class="btn btn-link">{{ __('Send the code again') }}</button>
            </form>
        </div>
    </div>
@endsection
