@extends('layouts.auth')
@section('title', __('Confirm password'))

@section('content')
    <h1 class="h3 mb-1">{{ __('Confirm your password') }}</h1>
    <p class="text-body-secondary mb-4">{{ __('This is a secure area. Please confirm your password to continue.') }}</p>

    <form method="POST" action="{{ route('password.confirm.store') }}" novalidate>
        @csrf
        <x-form.input name="password" type="password" :label="__('Password')" required autofocus autocomplete="current-password" />
        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('Confirm') }}</button>
    </form>
@endsection
