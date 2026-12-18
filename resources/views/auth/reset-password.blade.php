@extends('layouts.auth')
@section('title', __('Set a new password'))

@section('content')
    <h1 class="h3 mb-4">{{ __('Set a new password') }}</h1>

    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" type="email" :label="__('Email')" :value="$request->email" required autocomplete="email" />
        <x-form.input name="password" type="password" :label="__('New password')" required autocomplete="new-password" :help="__('At least 8 characters with letters and numbers.')" />
        <x-form.input name="password_confirmation" type="password" :label="__('Confirm password')" required autocomplete="new-password" />
        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('Save password') }}</button>
    </form>
@endsection
