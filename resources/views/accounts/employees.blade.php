@extends('layouts.app')
@section('title', __('Employees'))

@section('content')
    <x-page-header :title="bi('Employees')" :description="__('Set salary terms and record monthly payments.')" :breadcrumbs="[__('Employees') => null]">
        <x-slot:actions>
            @can('payroll.manage')
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('accounts.employees.create') }}"><i class="bi bi-plus-lg"></i> {{ __('Add employee') }}</button>
            @endcan
        </x-slot:actions>
    </x-page-header>
    <x-data-table :table="$table" :url="route('accounts.employees')" />
@endsection
