@extends('layouts.field', ['fieldApp' => 'collector'])
@php use App\Support\Format; use App\Support\Html; @endphp
@section('title', $zone?->localName() ?? ($search !== '' ? __('Search') : __('Dues')))
@section('back', route('collector.home'))

@section('content')
    <form method="GET" action="{{ route('collector.dues') }}" class="mb-3" role="search">
        @if ($zone)<input type="hidden" name="zone" value="{{ $zone->id }}">@endif
        <div class="collector-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-lg" placeholder="{{ __('Name, ID or mobile') }}" aria-label="{{ __('Search subscribers') }}">
        </div>
    </form>

    @if ($subscribers->isEmpty())
        <x-empty-state icon="search" :title="$search !== '' ? __('Nothing found') : __('No dues here')" :text="$search !== '' ? __('Try the name, subscriber ID or mobile number.') : null" />
    @else
        <div class="list-group collector-list mb-3">
            @foreach ($subscribers as $subscriber)
                <a href="{{ route('collector.subscriber', $subscriber) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-medium text-truncate">{{ $subscriber->localName() }}</span>
                        <span class="small text-body-secondary">{{ $subscriber->code }}@if ($subscriber->phone) · {{ Format::digits($subscriber->phone) }}@endif</span>
                        <span class="d-block small text-body-secondary text-truncate">{{ $subscriber->address }}</span>
                    </span>
                    <span class="text-end">
                        @if ((float) $subscriber->due_total > 0)
                            <span class="d-block fw-semibold text-danger text-nowrap">{{ Format::money($subscriber->due_total) }}</span>
                        @else
                            <span class="d-block small text-success text-nowrap">{{ __('Paid up') }}</span>
                        @endif
                        {!! Html::badge($subscriber->status) !!}
                    </span>
                </a>
            @endforeach
        </div>
        {{ $subscribers->onEachSide(1)->links() }}
    @endif
@endsection
