@extends('layouts.app')
@php
    use App\Modules\Resellers\Models\ResellerTransaction;
    use App\Support\Format;
@endphp
@section('title', __('Reseller panel'))

@section('content')
    <x-page-header :title="$reseller->company ?: $reseller->name" :description="__('Your customers, balance and statement.')" :breadcrumbs="[__('Reseller Panel') => null]">
        <x-slot:actions>
            <a href="{{ route('reseller.subscribers.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('Add subscriber') }}</a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Balance')" :value="Format::money($reseller->balance)" icon="wallet2" :tone="(float) $reseller->balance < 0 ? 'danger' : 'success'"
                :hint="(float) $reseller->credit_limit > 0 ? __('Credit limit :amount', ['amount' => Format::money($reseller->credit_limit)]) : __('Ask the office to recharge')" :href="route('reseller.statement')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Subscribers')" :value="Format::number((int) $counts->total)" icon="people-fill" tone="info"
                :hint="__(':active active · :pending pending', ['active' => Format::number((int) $counts->active), 'pending' => Format::number((int) $counts->pending)])" :href="route('reseller.subscribers.index')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Bills due')" :value="Format::money($due)" icon="receipt" tone="danger"
                :hint="__(':count expired', ['count' => Format::number((int) $counts->expired)])" :href="route('reseller.subscribers.index', ['filters' => ['due' => 'due']])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Commission this month')" :value="Format::money($month['earned'])" icon="percent" tone="warning"
                :hint="__('Renewals used :amount', ['amount' => Format::money(abs($month['renewal']))])" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-7">
            <x-card flush :title="__('Expiring in the next 7 days')">
                @if ($expiring->isEmpty())
                    <x-empty-state icon="calendar-check" :title="__('Nothing expiring soon')" :text="__('Lines that end in the next week show here.')" />
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($expiring as $subscriber)
                            <a href="{{ route('reseller.subscribers.show', $subscriber) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                                <span class="min-w-0">
                                    <span class="fw-medium">{{ $subscriber->name }}</span>
                                    <span class="d-block small text-body-secondary">{{ $subscriber->code }} · {{ $subscriber->package?->localName() }}</span>
                                </span>
                                <span class="small text-nowrap">{{ Format::date($subscriber->expires_at) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
        <div class="col-xl-5">
            <x-card flush :title="__('Recent balance activity')">
                <x-slot:actions><a href="{{ route('reseller.statement') }}" class="btn btn-sm btn-white">{{ __('Statement') }}</a></x-slot:actions>
                @if ($recent->isEmpty())
                    <x-empty-state icon="journal-text" :title="__('No activity yet')" :text="__('Recharges, renewals and commission show here.')" />
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($recent as $line)
                            <div class="list-group-item d-flex justify-content-between gap-2">
                                <span class="min-w-0">
                                    <span class="small fw-medium">{{ __(ResellerTransaction::TYPES[$line->type] ?? $line->type) }}</span>
                                    <span class="d-block small text-body-secondary text-truncate">{{ $line->description }}</span>
                                </span>
                                <span class="text-end text-nowrap">
                                    <span class="fw-medium {{ $line->isCredit() ? 'text-success' : 'text-danger' }}">{{ $line->isCredit() ? '+' : '−' }}{{ Format::money(abs((float) $line->amount)) }}</span>
                                    <span class="d-block small text-body-secondary">{{ Format::ago($line->created_at) }}</span>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
