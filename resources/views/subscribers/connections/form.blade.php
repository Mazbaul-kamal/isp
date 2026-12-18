@extends('layouts.app')
@php
    $editing = $connection->exists;
    $sources = collect(App\Modules\Subscribers\Models\ConnectionRequest::SOURCES)->map(fn ($s) => __($s))->all();
@endphp
@section('title', $editing ? __('Edit request') : __('New request'))

@section('content')
    <x-page-header :title="$editing ? $connection->number : bi('New request')"
        :breadcrumbs="[__('New Connections') => route('connections.index'), ($editing ? __('Edit') : __('New request')) => null]" />

    <form method="POST" action="{{ $editing ? route('connections.update', $connection) : route('connections.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row g-4">
            <div class="col-lg-8">
                <x-card>
                    <div class="row">
                        <x-form.input name="name" :label="__('Applicant name')" :value="$connection->name" required class="col-md-6 mb-3" />
                        <x-form.input name="phone" :label="__('Mobile number')" :value="$connection->phone" icon="phone" placeholder="01XXXXXXXXX" inputmode="tel" required class="col-md-6 mb-3" />
                        <x-form.textarea name="address" :label="__('Address')" :value="$connection->address" rows="2" required class="col-12 mb-3" />
                        <x-form.select name="zone_id" :label="__('Zone')" :options="$zones" :value="$connection->zone_id" :placeholder="__('Select zone')" class="col-md-6 mb-3" />
                        <x-form.select name="package_id" :label="__('Package wanted')" :options="$packages" :value="$connection->package_id" :placeholder="__('Select package')" class="col-md-6 mb-3" />
                        <x-form.textarea name="notes" :label="__('Notes')" :value="$connection->notes" rows="2" class="col-12 mb-0" />
                    </div>
                </x-card>
            </div>
            <div class="col-lg-4">
                <x-card>
                    <x-form.select name="source" :label="__('Received via')" :options="$sources" :value="$connection->source" :tom="false" required />
                    <x-form.input name="connection_charge" type="number" min="0" step="0.01" :label="__('Connection charge')" :value="$connection->connection_charge" icon="currency-exchange" class="mb-0" />
                </x-card>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ $editing ? route('connections.show', $connection) : route('connections.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Save') }}</button>
        </div>
    </form>
@endsection
