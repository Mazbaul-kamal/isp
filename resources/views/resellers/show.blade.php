@extends('layouts.app')
@php
    use App\Modules\Resellers\Models\Reseller;
    use App\Support\Format;
    use App\Support\Html;
@endphp
@section('title', $reseller->displayName())

@section('content')
    <x-page-header :title="$reseller->company ?: $reseller->name" :description="$reseller->code.' · '.($reseller->company ? $reseller->name.' · ' : '').Format::digits((string) $reseller->phone)"
        :breadcrumbs="[__('Resellers') => route('resellers.index'), (string) $reseller->code => null]">
        <x-slot:actions>
            <a href="{{ route('resellers.statement.pdf', $reseller) }}" target="_blank" rel="noopener" class="btn btn-white"><i class="bi bi-file-earmark-pdf"></i> {{ __('Statement PDF') }}</a>
            @can('resellers.manage')
                <a href="{{ route('resellers.edit', $reseller) }}" class="btn btn-white"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
            @endcan
            @can('resellers.recharge')
                <button type="button" class="btn btn-white" data-remote-offcanvas="{{ route('resellers.adjust.form', $reseller) }}"><i class="bi bi-sliders"></i> {{ __('Adjust') }}</button>
                <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('resellers.recharge.form', $reseller) }}"><i class="bi bi-wallet2"></i> {{ __('Recharge') }}</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @unless ($reseller->isActive())
        <div class="alert alert-warning d-flex gap-2" role="alert"><i class="bi bi-pause-circle"></i><div>{{ __('This reseller is suspended. It cannot sign in or renew customers.') }}</div></div>
    @endunless

    <div class="row g-4 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Balance')" :value="Format::money($reseller->balance)" icon="wallet2" :tone="(float) $reseller->balance < 0 ? 'danger' : 'success'"
                :hint="(float) $reseller->credit_limit > 0 ? __('Credit limit :amount', ['amount' => Format::money($reseller->credit_limit)]) : __('Prepaid')" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Subscribers')" :value="Format::number((int) $counts->total)" icon="people-fill" tone="info"
                :hint="__(':active active · :expired expired', ['active' => Format::number((int) $counts->active), 'expired' => Format::number((int) $counts->expired)])"
                :href="route('subscribers.index', ['filters' => ['reseller_id' => $reseller->id]])" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Recharged this month')" :value="Format::money($month['recharge'])" icon="arrow-down-circle" tone="primary" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="__('Commission this month')" :value="Format::money($month['earned'])" icon="percent" tone="warning"
                :hint="__('Renewals used :amount', ['amount' => Format::money(abs($month['renewal']))])" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <x-data-table :table="$table" :url="route('resellers.show', $reseller)" />
        </div>
        <div class="col-xl-4">
            <x-card :title="__('Account')" class="mb-4">
                <dl class="row small mb-0">
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Status') }}</dt>
                    <dd class="col-7">{!! Html::badge($reseller->status, __(Reseller::STATUSES[$reseller->status] ?? $reseller->status)) !!}</dd>
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Commission') }}</dt>
                    <dd class="col-7">{{ Format::number((float) $reseller->commission_rate, 2) }}%</dd>
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Renew automatically') }}</dt>
                    <dd class="col-7">{{ $reseller->auto_renew ? __('Yes') : __('No') }}</dd>
                    @if ($reseller->email)
                        <dt class="col-5 fw-normal text-body-secondary">{{ __('Email') }}</dt>
                        <dd class="col-7 text-break">{{ $reseller->email }}</dd>
                    @endif
                    @if ($reseller->address)
                        <dt class="col-5 fw-normal text-body-secondary">{{ __('Address') }}</dt>
                        <dd class="col-7">{{ $reseller->address }}</dd>
                    @endif
                    <dt class="col-5 fw-normal text-body-secondary">{{ __('Added') }}</dt>
                    <dd class="col-7 mb-0">{{ Format::date($reseller->created_at) }}</dd>
                </dl>
                @if ($reseller->notes)
                    <div class="small text-body-secondary border-top pt-2 mt-2">{{ $reseller->notes }}</div>
                @endif
            </x-card>

            <x-card :title="__('Panel logins')" class="mb-4">
                @forelse ($reseller->users as $login)
                    <div class="d-flex justify-content-between align-items-start small {{ $loop->last ? '' : 'mb-2' }}">
                        <div class="min-w-0">
                            <div class="fw-medium text-break">{{ $login->email }}</div>
                            <div class="text-body-secondary">{{ $login->phone ? Format::digits($login->phone).' · ' : '' }}{{ $login->last_login_at ? __('Last login :time', ['time' => Format::ago($login->last_login_at)]) : __('Never signed in') }}</div>
                        </div>
                        {!! Html::badge($login->status) !!}
                    </div>
                @empty
                    <p class="small text-body-secondary mb-0">{{ __('No login yet. Add one from Edit so the reseller can use its panel.') }}</p>
                @endforelse
            </x-card>

            <x-card flush :title="__('Package prices')">
                @can('resellers.manage')
                    <x-slot:actions><a href="{{ route('resellers.prices', $reseller) }}" class="btn btn-sm btn-white"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a></x-slot:actions>
                @endcan
                @if ($prices->isEmpty())
                    <div class="card-body small text-body-secondary">{{ __('No active packages.') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th scope="col">{{ __('Package') }}</th><th scope="col" class="text-end">{{ __('Wholesale') }}</th><th scope="col" class="text-end">{{ __('Retail') }}</th></tr></thead>
                            <tbody>
                                @foreach ($prices as $row)
                                    <tr>
                                        <td>{{ $row['package']->localName() }}@if ($row['custom']) <i class="bi bi-pin-angle-fill text-primary small" title="{{ __('Own price') }}"></i>@endif</td>
                                        <td class="text-end text-nowrap fw-medium">{{ Format::money($row['wholesale']) }}</td>
                                        <td class="text-end text-nowrap text-body-secondary">{{ Format::money($row['retail']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
