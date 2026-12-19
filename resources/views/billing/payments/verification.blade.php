@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Verify Payments'))

@section('content')
    <x-page-header :title="bi('Verify Payments')" :description="__('bKash, Nagad, Rocket and bank payments wait here until someone checks the transaction. Verifying adds the money to the subscriber\'s bill and turns the line back on if needed.')"
        :breadcrumbs="[__('Payments') => route('payments.index'), __('Verify Payments') => null]" />

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Waiting')" :value="Format::number($waiting)" icon="hourglass-split" tone="warning" />
        </div>
        <div class="col-6 col-xl-3">
            <x-stat-card :label="__('Amount waiting')" :value="Format::money($waitingAmount)" icon="cash-stack" />
        </div>
    </div>

    <x-data-table :table="$table" :url="route('payments.verification')" />
@endsection
