@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', $item->localName())

@section('content')
    <x-page-header :title="$item->localName()" :description="implode(' · ', array_filter([$item->categoryLabel(), $item->sku, $item->track_serial ? __('Serial tracked') : null]))"
        :breadcrumbs="[__('Inventory') => route('inventory.items.index'), $item->name => null]">
        <x-slot:actions>
            @can('inventory.stock')
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('inventory.items.stock-in', $item) }}"><i class="bi bi-box-arrow-in-down"></i> {{ __('Stock in') }}</button>
            @endcan
            @can('inventory.issue')
                <button type="button" class="btn btn-white" data-remote-offcanvas="{{ route('inventory.items.issue', $item) }}"><i class="bi bi-box-arrow-up-right"></i> {{ __('Issue') }}</button>
                <button type="button" class="btn btn-white" data-remote-offcanvas="{{ route('inventory.items.return', $item) }}"><i class="bi bi-arrow-return-left"></i> {{ __('Return') }}</button>
            @endcan
            @canany(['inventory.stock', 'inventory.manage'])
                <div class="dropdown">
                    <button class="btn btn-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('More actions') }}"><i class="bi bi-three-dots"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @can('inventory.stock')
                            <li><button type="button" class="dropdown-item" data-remote-offcanvas="{{ route('inventory.items.stock-out', $item) }}"><i class="bi bi-box-arrow-down me-2"></i>{{ __('Stock out') }}</button></li>
                        @endcan
                        @can('inventory.manage')
                            <li><button type="button" class="dropdown-item" data-remote-offcanvas="{{ route('inventory.items.edit', $item) }}"><i class="bi bi-pencil me-2"></i>{{ __('Edit') }}</button></li>
                            <li>
                                <form method="POST" action="{{ route('inventory.items.destroy', $item) }}" data-confirm="{{ __('Delete :name? Its stock history is kept.', ['name' => $item->name]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>{{ __('Delete') }}</button>
                                </form>
                            </li>
                        @endcan
                    </ul>
                </div>
            @endcanany
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><x-stat-card :label="__('In store')" :value="Format::number($summary['store']).' '.$item->unitLabel()" icon="building" :tone="$item->isLowStock() ? 'warning' : 'primary'"
            :hint="$item->isLowStock() ? __('Low stock (alert at :qty)', ['qty' => Format::number($item->low_stock_level)]) : __('Worth :amount', ['amount' => Format::money($item->stockValue())])" /></div>
        <div class="col-6 col-lg-3"><x-stat-card :label="__('With technicians')" :value="Format::number($summary['technicians']).' '.$item->unitLabel()" icon="person-badge" tone="info" /></div>
        <div class="col-6 col-lg-3"><x-stat-card :label="__('At customers')" :value="Format::number($summary['installed']).' '.$item->unitLabel()" icon="house-check" tone="success" /></div>
        <div class="col-6 col-lg-3"><x-stat-card :label="__('Faulty')" :value="Format::number($summary['faulty'])" icon="tools" :tone="$summary['faulty'] > 0 ? 'danger' : 'secondary'" :hint="$item->track_serial ? __('Waiting for repair or write-off') : __('Not tracked for this item')" /></div>
    </div>

    @if ($holders->isNotEmpty())
        <x-card flush :title="__('With technicians')" class="mb-4">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th scope="col">{{ __('Technician') }}</th><th scope="col" class="text-end">{{ __('Quantity') }}</th></tr></thead>
                    <tbody>
                        @foreach ($holders as $holding)
                            <tr><td>{{ $holding->user->name }} <span class="small text-body-secondary">{{ $holding->user->phone }}</span></td><td class="text-end fw-medium">{{ Format::number($holding->qty) }} {{ $item->unitLabel() }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    @endif

    @if ($item->track_serial)
        <h2 class="fs-6 fw-semibold mb-2">{{ __('Serial numbers') }}</h2>
        <div class="mb-4"><x-data-table :table="$serialsTable" :url="route('inventory.items.serials', $item)" /></div>
    @endif

    <h2 class="fs-6 fw-semibold mb-2 mt-4">{{ __('Stock ledger') }}</h2>
    <x-data-table :table="$ledger" :url="route('inventory.items.show', $item)" />
@endsection
