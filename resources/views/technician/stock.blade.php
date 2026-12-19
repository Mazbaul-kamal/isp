@extends('layouts.field', ['fieldApp' => 'technician'])
@php use App\Support\Format; @endphp
@section('title', __('My stock'))

@section('content')
    <div class="d-flex align-items-center mb-2">
        <h2 class="fs-6 fw-semibold mb-0 flex-grow-1">{{ __('Carrying now') }}</h2>
        @if ($holdings->isNotEmpty())
            <a href="{{ route('technician.stock.use') }}" class="btn btn-sm btn-primary"><i class="bi bi-house-check"></i> {{ __('Use on site') }}</a>
        @endif
    </div>
    @if ($holdings->isEmpty())
        <x-empty-state icon="box-seam" :title="__('You are not carrying any stock')" :text="__('Collect ONUs, cable and connectors from the store; they show here.')" />
    @else
        <div class="list-group collector-list mb-4">
            @foreach ($holdings as $holding)
                <div class="list-group-item">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-medium">{{ $holding->item->localName() }}</span>
                        <span class="fw-semibold text-nowrap">{{ Format::number($holding->qty) }} {{ $holding->item->unitLabel() }}</span>
                    </div>
                    @if ($list = $serials->get($holding->item_id))
                        <div class="small text-body-secondary font-monospace text-break">{{ $list->pluck('serial')->implode(', ') }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($recent->isNotEmpty())
        <h2 class="fs-6 fw-semibold mb-2">{{ __('Recent') }}</h2>
        <div class="list-group collector-list">
            @foreach ($recent as $move)
                <div class="list-group-item">
                    <div class="d-flex justify-content-between gap-2">
                        <span>{{ $move->typeLabel() }} · {{ $move->item->localName() }}</span>
                        <span class="text-nowrap">{{ Format::number($move->qty) }} {{ $move->item->unitLabel() }}</span>
                    </div>
                    <div class="small text-body-secondary">
                        {{ Format::dateTime($move->created_at) }}@if ($move->serial) · <span class="font-monospace">{{ $move->serial->serial }}</span>@endif @if ($move->subscriber) · {{ $move->subscriber->code }} {{ $move->subscriber->name }}@endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
