@extends('layouts.app')
@section('title', __('Ticket Categories'))

@section('content')
    <x-page-header :title="bi('Ticket Categories')" :description="__('Kinds of complaints and how many hours you allow to fix each one (SLA).')"
        :breadcrumbs="[__('Support') => route('tickets.index'), __('Ticket Categories') => null]">
        <x-slot:actions>
            <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('ticket-categories.create') }}"><i class="bi bi-plus-lg"></i> {{ __('Add category') }}</button>
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('ticket-categories.index')" />
@endsection
