@extends('layouts.portal')
@php use App\Support\Format; @endphp
@section('title', __('Account'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="fw-semibold fs-5">{{ $subscriber->name }}</div>
            <dl class="row small mb-0 mt-2">
                <dt class="col-5 fw-normal text-body-secondary">{{ __('Customer ID') }}</dt><dd class="col-7">{{ $subscriber->code }}</dd>
                <dt class="col-5 fw-normal text-body-secondary">{{ __('Mobile') }}</dt><dd class="col-7">{{ Format::digits((string) $subscriber->phone) }}</dd>
                <dt class="col-5 fw-normal text-body-secondary">{{ __('PPPoE username') }}</dt><dd class="col-7"><code>{{ $subscriber->pppoe_username ?? '—' }}</code></dd>
                <dt class="col-5 fw-normal text-body-secondary">{{ __('Package') }}</dt><dd class="col-7">{{ $subscriber->package?->localName() }} · {{ $subscriber->package?->speedLabel() }}</dd>
                <dt class="col-5 fw-normal text-body-secondary">{{ __('Area') }}</dt><dd class="col-7">{{ $subscriber->zone?->localName() }}</dd>
                <dt class="col-5 fw-normal text-body-secondary">{{ __('Address') }}</dt><dd class="col-7 mb-0">{{ $subscriber->address }}</dd>
            </dl>
            <p class="small text-body-secondary mt-3 mb-0">{{ __('To correct your details, call us or open a complaint.') }}</p>
        </div>
    </div>

    <div class="list-group collector-list mb-3">
        <a href="{{ route('portal.packages') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2"><i class="bi bi-arrow-up-circle text-primary"></i><span class="flex-grow-1">{{ __('Change package') }}</span><i class="bi bi-chevron-right"></i></a>
        <a href="{{ route('portal.payments') }}" class="list-group-item list-group-item-action d-flex align-items-center gap-2"><i class="bi bi-wallet2 text-primary"></i><span class="flex-grow-1">{{ __('Payment history') }}</span><i class="bi bi-chevron-right"></i></a>
    </div>

    @if ($otherAccounts->isNotEmpty())
        <h2 class="fs-6 fw-semibold mb-2">{{ __('Other connections on this number') }}</h2>
        <div class="list-group collector-list mb-3">
            @foreach ($otherAccounts as $account)
                <form method="POST" action="{{ route('portal.accounts.choose', $account) }}" class="list-group-item p-0">@csrf
                    <button type="submit" class="btn w-100 text-start d-flex align-items-center gap-2 p-3"><i class="bi bi-router"></i><span class="flex-grow-1">{{ $account->name }} · {{ $account->code }}</span><i class="bi bi-arrow-left-right"></i></button>
                </form>
            @endforeach
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="small fw-medium mb-2">{{ __('Appearance') }}</div>
            <div class="btn-group w-100" role="group" aria-label="{{ __('Appearance') }}">
                <button type="button" class="btn btn-outline-secondary" data-theme-value="light"><i class="bi bi-sun"></i> {{ __('Light') }}</button>
                <button type="button" class="btn btn-outline-secondary" data-theme-value="dark"><i class="bi bi-moon-stars"></i> {{ __('Dark') }}</button>
                <button type="button" class="btn btn-outline-secondary" data-theme-value="auto"><i class="bi bi-circle-half"></i> {{ __('Auto') }}</button>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('portal.logout') }}">@csrf
        <button type="submit" class="btn btn-white text-danger w-100"><i class="bi bi-box-arrow-right"></i> {{ __('Sign out') }}</button>
    </form>
@endsection
