@extends('layouts.app')
@section('title', __('Payroll'))

@section('content')
    <x-page-header :title="bi('Payroll')" :description="__('Paid salaries, collection commissions and deductions.')" :breadcrumbs="[__('Payroll') => null]">
        <x-slot:actions>
            @can('payroll.manage')
                <a class="btn btn-primary" href="{{ route('accounts.employees') }}">{{ __('Pay an employee') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>
    <x-data-table :table="$table" :url="route('accounts.payroll')" />
@endsection
