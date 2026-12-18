@extends('layouts.auth')
@section('title', __('Forgot password'))

@section('content')
    <h1 class="h3 mb-1">{{ __('Forgot your password?') }}</h1>
    <p class="text-body-secondary mb-4">{{ __('Enter your email and we will send you a link to set a new password.') }}</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-form.input name="email" type="email" :label="__('Email')" icon="envelope" required autofocus autocomplete="email" />
        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('Send reset link') }}</button>
    </form>

    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}"><i class="bi bi-arrow-left"></i> {{ __('Back to sign in') }}</a></p>
@endsection
