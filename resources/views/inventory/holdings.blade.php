@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Technician stock'))

@section('content')
    <x-page-header :title="bi('Technician stock')" :description="__('What each technician has taken from the store and not yet installed or returned.')"
        :breadcrumbs="[__('Inventory') => route('inventory.items.index'), __('Technician stock') => null]" />

    @if ($technicians->isEmpty())
        <x-card><x-empty-state icon="person-badge" :title="__('No stock with technicians')" :text="__('Stock issued to a technician shows here until it is installed or returned.')" /></x-card>
    @else
        <div class="row g-4">
            @foreach ($technicians as $technician)
                <div class="col-md-6 col-xl-4">
                    <x-card flush :title="$technician->name" :subtitle="$technician->phone" class="h-100">
                        <ul class="list-group list-group-flush">
                            @foreach ($technician->inventoryHoldings as $holding)
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between gap-2">
                                        <a href="{{ route('inventory.items.show', $holding->item) }}">{{ $holding->item->localName() }}</a>
                                        <span class="fw-medium text-nowrap">{{ Format::number($holding->qty) }} {{ $holding->item->unitLabel() }}</span>
                                    </div>
                                    @if ($list = $serials->get($technician->id.'-'.$holding->item_id))
                                        <div class="small text-body-secondary font-monospace text-break">{{ $list->pluck('serial')->implode(', ') }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </x-card>
                </div>
            @endforeach
        </div>
    @endif
@endsection
