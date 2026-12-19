@extends('layouts.field', ['fieldApp' => 'collector'])
@php use App\Support\Format; @endphp
@section('title', __('Collector'))

@section('content')
    <form method="GET" action="{{ route('collector.dues') }}" class="mb-3" role="search">
        <div class="collector-search">
            <i class="bi bi-search"></i>
            <input type="search" name="q" class="form-control form-control-lg" placeholder="{{ __('Name, ID or mobile') }}" aria-label="{{ __('Search subscribers') }}">
        </div>
    </form>

    <div class="row g-2 mb-3">
        <div class="col-6">
            <div class="collector-stat">
                <div class="collector-stat-label">{{ __('Collected today') }}</div>
                <div class="collector-stat-value">{{ Format::money($todayTotal) }}</div>
                <div class="small text-body-secondary">{{ __(':count payments', ['count' => Format::number($todayCount)]) }}</div>
            </div>
        </div>
        <div class="col-6">
            <a href="{{ route('collector.collections') }}" class="collector-stat collector-stat-link">
                <div class="collector-stat-label">{{ __('Cash in hand') }}</div>
                <div class="collector-stat-value text-warning-emphasis">{{ Format::money($cash['amount']) }}</div>
                <div class="small text-body-secondary">{{ __('Submit to office') }} <i class="bi bi-chevron-right"></i></div>
            </a>
        </div>
    </div>

    <div class="d-flex align-items-center mb-2">
        <h2 class="fs-6 fw-semibold mb-0 flex-grow-1">{{ __('Areas with dues') }}</h2>
        <a href="{{ route('collector.dues') }}" class="small">{{ __('All dues') }}</a>
    </div>
    @if ($areas->isEmpty())
        <x-empty-state icon="emoji-smile" :title="__('No dues in your areas')" :text="__('Everyone has paid. Search above to take an advance payment.')" />
    @else
        <div class="list-group collector-list">
            @foreach ($areas as $area)
                <a href="{{ route('collector.dues', $area['zone'] ? ['zone' => $area['zone']->id] : []) }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <span class="collector-list-icon"><i class="bi bi-geo-alt"></i></span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-medium text-truncate">{{ $area['zone']?->localName() ?? __('No area') }}</span>
                        <span class="small text-body-secondary">{{ __(':count subscribers', ['count' => Format::number($area['subscribers'])]) }}</span>
                    </span>
                    <span class="fw-semibold text-danger text-nowrap">{{ Format::money($area['due']) }}</span>
                </a>
            @endforeach
        </div>
    @endif
@endsection
