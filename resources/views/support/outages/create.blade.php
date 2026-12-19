@extends('layouts.app')
@section('title', __('Announce outage'))

@section('content')
    <x-page-header :title="bi('Announce outage')" :breadcrumbs="[__('Outages') => route('outages.index'), __('Announce') => null]" />

    <form method="POST" action="{{ route('outages.store') }}" novalidate>
        @csrf
        <div class="row g-4">
            <div class="col-xl-8">
                <x-card>
                    <x-form.input name="title" :label="__('Title')" :placeholder="__('e.g. Fiber cut on Sherpur road')" required />
                    <x-form.select name="zones[]" :label="__('Affected zones')" :options="$zones" multiple required :help="__('Sub-zones are included.')" />
                    <x-form.textarea name="message" :label="__('Message for customers')" rows="2" required :placeholder="__('e.g. Fiber cable was cut by road work. Our team is fixing it.')"
                        :help="__('Goes into the outage SMS in place of {message}. Keep it short.')" />
                    <div class="row">
                        <x-form.input name="starts_at" :label="__('Started')" :value="now()->format('Y-m-d H:i')" data-datepicker="datetime" required class="col-md-6 mb-0" />
                        <x-form.input name="expected_end_at" :label="__('Expected fix time')" data-datepicker="datetime" class="col-md-6 mb-0" />
                    </div>
                </x-card>
            </div>
            <div class="col-xl-4">
                <x-card :title="__('Notify customers')">
                    <x-form.switch name="send_sms" :label="__('SMS active subscribers in these zones')" :checked="(bool) old('send_sms', true)"
                        :help="__('Uses the outage SMS from Settings → Support. One SMS per mobile number.')" class="mb-0" />
                </x-card>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('outages.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-megaphone"></i> {{ __('Announce') }}</button>
        </div>
    </form>
@endsection
