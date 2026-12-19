@extends('layouts.app')
@section('title', __('My Subscribers'))

@section('content')
    <x-page-header :title="bi('My Subscribers')" :description="__('Renew a customer to pay its bill from your balance at your wholesale price.')"
        :breadcrumbs="[__('Reseller Panel') => route('reseller.home'), __('My Subscribers') => null]">
        <x-slot:actions>
            <a href="{{ route('reseller.subscribers.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('Add subscriber') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('reseller.subscribers.index')" />
@endsection
