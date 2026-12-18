@extends('layouts.auth')
@section('title', __('Two-factor authentication'))

@section('content')
    <div x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <h1 class="h3 mb-1">{{ __('Two-factor authentication') }}</h1>
        <p class="text-body-secondary mb-4" x-show="!recovery">{{ __('Enter the 6-digit code from your authenticator app.') }}</p>
        <p class="text-body-secondary mb-4" x-show="recovery" x-cloak>{{ __('Enter one of your emergency recovery codes.') }}</p>

        <form method="POST" action="{{ route('two-factor.login.store') }}" novalidate>
            @csrf
            <template x-if="!recovery">
                <x-form.input name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" autofocus maxlength="6" />
            </template>
            <template x-if="recovery">
                <x-form.input name="recovery_code" :label="__('Recovery code')" autocomplete="one-time-code" />
            </template>
            <button type="submit" class="btn btn-primary w-100 py-2">{{ __('Verify') }}</button>
        </form>

        <button type="button" class="btn btn-link w-100 mt-3" x-on:click="recovery = !recovery">
            <span x-show="!recovery">{{ __('Use a recovery code') }}</span>
            <span x-show="recovery" x-cloak>{{ __('Use an authentication code') }}</span>
        </button>
    </div>
@endsection
