@extends('layouts.app')
@php use App\Modules\Support\Models\Ticket; @endphp
@section('title', __('New ticket'))

@section('content')
    <x-page-header :title="bi('New ticket')" :breadcrumbs="[__('Tickets') => route('tickets.index'), __('New') => null]" />

    <form method="POST" action="{{ route('tickets.store') }}" novalidate x-data="{ known: {{ $subscriber || ! old('contact_name') ? 'true' : 'false' }} }">
        @csrf
        <div class="row g-4">
            <div class="col-xl-8">
                <x-card>
                    <div class="form-section">
                        <div class="form-section-title">{{ __('Customer') }}</div>
                        <div class="form-section-description">{{ __('Search by ID, name, mobile or PPPoE username. For a caller who is not a subscriber, write the name and mobile instead.') }}</div>
                        <div class="btn-group mb-3" role="group" aria-label="{{ __('Customer') }}">
                            <button type="button" class="btn btn-sm" :class="known ? 'btn-primary' : 'btn-white'" x-on:click="known = true">{{ __('Subscriber') }}</button>
                            <button type="button" class="btn btn-sm" :class="known ? 'btn-white' : 'btn-primary'" x-on:click="known = false">{{ __('Other caller') }}</button>
                        </div>
                        <div x-show="known">
                            <x-form.select name="subscriber_id" :label="__('Subscriber')" :options="$subscriber ? [$subscriber->id => $subscriber->code.' · '.$subscriber->name.' · '.$subscriber->phone] : []"
                                :value="$subscriber?->id" :placeholder="__('Type to search…')" :data-remote="route('subscribers.lookup')" x-bind:disabled="! known" />
                        </div>
                        <div class="row" x-show="! known" x-cloak>
                            <x-form.input name="contact_name" :label="__('Caller name')" class="col-md-6 mb-3" x-bind:disabled="known" />
                            <x-form.input name="contact_phone" :label="__('Caller mobile')" placeholder="01XXXXXXXXX" inputmode="tel" icon="phone" class="col-md-6 mb-3" x-bind:disabled="known" />
                            <x-form.select name="zone_id" :label="__('Zone')" :options="$zones" :placeholder="__('Select zone')" class="col-md-6 mb-3" x-bind:disabled="known" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Problem') }}</div>
                        <div class="row">
                            <x-form.select name="category_id" :label="__('Category')" :options="$categories" :placeholder="__('Select')" required class="col-md-6 mb-3" />
                            <x-form.input name="subject" :label="__('Subject')" :placeholder="__('e.g. No internet since morning')" required class="col-md-6 mb-3" />
                            <x-form.textarea name="description" :label="__('Details')" rows="3" class="col-12 mb-0" />
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="col-xl-4">
                <x-card :title="__('Handling')">
                    <x-form.select name="channel" :label="__('Received by')" :options="collect(Ticket::CHANNELS)->map(fn ($c) => __($c))->all()" :value="$ticket->channel" :tom="false" required />
                    <x-form.select name="priority" :label="__('Priority')" :options="collect(Ticket::PRIORITIES)->map(fn ($p) => __($p))->all()" :value="$ticket->priority" :tom="false" required
                        :help="__('High halves the SLA time, urgent quarters it, low doubles it.')" />
                    @if ($staff !== [])
                        <x-form.select name="assigned_to" :label="__('Assign to')" :options="$staff" :placeholder="__('Leave in the queue')" class="mb-0" />
                    @endif
                </x-card>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('tickets.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Open ticket') }}</button>
        </div>
    </form>
@endsection
