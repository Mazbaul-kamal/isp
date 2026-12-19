@extends('layouts.app')
@php
    $labels = [
        'general' => ['General', 'building'],
        'localization' => ['Language & Format', 'translate'],
        'modules' => ['Modules', 'grid'],
        'security' => ['Security', 'shield-lock'],
        'sms' => ['SMS Gateway', 'chat-dots'],
        'subscribers' => ['Subscribers', 'people'],
        'billing' => ['Billing Rules', 'receipt'],
        'support' => ['Support', 'headset'],
        'portal' => ['Self-care portal', 'phone'],
        'network' => ['Network', 'router'],
    ];
    $canUpdate = auth()->user()->can('settings.update');
@endphp
@section('title', __('Settings'))

@section('content')
    <x-page-header :title="bi('Settings')" :breadcrumbs="[__('Settings') => route('settings.edit'), __($labels[$group][0]) => null]" />

    <div class="row g-4">
        <div class="col-lg-3">
            <nav class="nav flex-column settings-nav card p-2" aria-label="{{ __('Settings sections') }}">
                @foreach ($groups as $g)
                    <a href="{{ route('settings.edit', $g) }}" class="nav-link {{ $g === $group ? 'active' : '' }}" @if ($g === $group) aria-current="page" @endif>
                        <i class="bi bi-{{ $labels[$g][1] }}"></i> {{ __($labels[$g][0]) }}
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="col-lg-9">
            <form method="POST" action="{{ route('settings.update', $group) }}" enctype="multipart/form-data" novalidate>
                @csrf
                @method('PUT')
                <fieldset @disabled(! $canUpdate)>
                    @include('core.settings.groups.'.$group)
                </fieldset>

                @if ($canUpdate)
                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Save settings') }}</button>
                    </div>
                @endif
            </form>

            @if ($group === 'sms' && $canUpdate)
                <x-card :title="__('Send a test SMS')" :subtitle="__('Check that the saved gateway settings work.')" class="mt-4">
                    <form method="POST" action="{{ route('settings.sms.test') }}" class="row g-2 align-items-end" novalidate>
                        @csrf
                        <x-form.input name="test_phone" :label="__('Mobile number')" placeholder="01XXXXXXXXX" class="col-md-4 mb-0" required />
                        <x-form.input name="test_message" :label="__('Message')" :value="__('Test message from :company', ['company' => $s['general.company_name']])" class="col-md-6 mb-0" required />
                        <div class="col-md-2"><button type="submit" class="btn btn-white w-100"><i class="bi bi-send"></i> {{ __('Send') }}</button></div>
                    </form>
                </x-card>
            @endif
        </div>
    </div>
@endsection
