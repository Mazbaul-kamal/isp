@extends('layouts.app')
@section('title', __('About'))

@section('content')
    <x-page-header :title="bi('About')" :breadcrumbs="[__('About') => null]" />

    <div class="row g-4">
        <div class="col-lg-5">
            <x-card>
                <x-logo size="lg" class="mb-3" />
                <h2 class="h5 mb-0">{{ config('app.product_name') }} <span class="text-body-secondary fw-normal">· {{ config('app.product_name_bn') }}</span></h2>
                <p class="text-body-secondary">{{ __('ISP billing & network management system') }}</p>
                <dl class="row small mb-0">
                    <dt class="col-5 text-body-secondary">{{ __('Version') }}</dt><dd class="col-7">{{ config('app.version') }}</dd>
                    <dt class="col-5 text-body-secondary">{{ __('Licensed to') }}</dt><dd class="col-7">{{ setting('general.company_name') }}</dd>
                    <dt class="col-5 text-body-secondary">{{ __('Product site') }}</dt><dd class="col-7"><a href="https://{{ config('app.product_domain') }}" target="_blank" rel="noopener">{{ config('app.product_domain') }}</a></dd>
                </dl>
            </x-card>

            <x-card :title="__('Support')" class="mt-4">
                <p class="mb-2">{{ __('Designed & Developed by') }} <strong>Mkodex</strong></p>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-1"><i class="bi bi-globe me-2 text-body-secondary"></i><a href="{{ config('app.vendor.website') }}" target="_blank" rel="noopener">{{ parse_url(config('app.vendor.website'), PHP_URL_HOST) }}</a></li>
                    <li class="mb-1"><i class="bi bi-envelope me-2 text-body-secondary"></i><a href="mailto:{{ config('app.vendor.support_email') }}">{{ config('app.vendor.support_email') }}</a></li>
                    @if (config('app.vendor.support_phone'))
                        <li><i class="bi bi-telephone me-2 text-body-secondary"></i><a href="tel:{{ config('app.vendor.support_phone') }}">{{ \App\Support\Format::digits(config('app.vendor.support_phone')) }}</a></li>
                    @endif
                </ul>
            </x-card>
        </div>
        <div class="col-lg-7">
            <x-card :title="__('Changelog')">
                <div class="changelog">{!! $changelog !!}</div>
            </x-card>
        </div>
    </div>
@endsection
