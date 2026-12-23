@extends('layouts.auth')
@section('title', __('Sign in'))

@section('content')
    <h1 class="h3 mb-1">{{ __('Welcome back') }}</h1>
    <p class="text-body-secondary mb-4">{{ __('Sign in with your email or mobile number.') }}</p>

    @include('auth.partials.demo-accounts')

    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <x-form.input name="login" :label="__('Email or mobile number')" icon="person" required autofocus autocomplete="username" placeholder="01XXXXXXXXX" />
        <x-form.input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">{{ __('Remember me') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="small">{{ __('Forgot password?') }}</a>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('Sign in') }} <i class="bi bi-arrow-right"></i></button>
    </form>
@endsection
