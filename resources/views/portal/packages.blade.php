@extends('layouts.portal')
@php use App\Support\Format; use App\Support\Html; @endphp
@section('title', __('Change package'))
@section('back', route('portal.account'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="small text-body-secondary">{{ __('Current package') }}</div>
            <div class="fw-semibold fs-5">{{ $subscriber->package?->localName() ?? '—' }}</div>
            <div class="small text-body-secondary">{{ $subscriber->package?->speedLabel() }} · {{ Format::money($subscriber->package->price ?? 0) }} / {{ __('month') }}</div>
        </div>
    </div>

    @if ($pending)
        <div class="alert alert-info d-flex flex-wrap gap-2 align-items-center" role="status">
            <i class="bi bi-hourglass-split"></i>
            <span class="flex-grow-1">{{ __('Your request for :package is waiting for the office.', ['package' => $pending->toPackage->localName()]) }}</span>
            <form method="POST" action="{{ route('portal.packages.cancel', $pending) }}" data-confirm="{{ __('Cancel this request?') }}">@csrf
                <button type="submit" class="btn btn-sm btn-white">{{ __('Cancel request') }}</button>
            </form>
        </div>
    @elseif (! $allowed)
        <x-empty-state icon="info-circle" :title="__('Please contact us to change your package')" :text="$subscriber->reseller_id ? __('Your connection is managed by your local reseller.') : __('Package changes for this connection are handled by the office.')" />
    @elseif ($options->isEmpty())
        <x-empty-state icon="box" :title="__('No other packages are available right now')" />
    @else
        <form method="POST" action="{{ route('portal.packages.store') }}" novalidate>
            @csrf
            <fieldset>
                <legend class="fs-6 fw-semibold">{{ __('Choose a package') }}</legend>
                <div class="list-group collector-list mb-3">
                    @foreach ($options as $package)
                        @php $quote = $quotes[$package->id]; @endphp
                        <label class="list-group-item d-flex gap-3 align-items-start">
                            <input class="form-check-input mt-1" type="radio" name="package_id" value="{{ $package->id }}" @checked((int) old('package_id') === $package->id)>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-flex justify-content-between gap-2"><span class="fw-medium">{{ $package->localName() }}</span><span class="fw-semibold text-nowrap">{{ Format::money($package->price) }}</span></span>
                                <span class="small text-body-secondary d-block">{{ $package->speedLabel() }}
                                    @if ($quote['days'] > 0 && $quote['amount'] != 0)
                                        · {{ $quote['amount'] > 0 ? __('About :amount extra for the :days days left', ['amount' => Format::money($quote['amount']), 'days' => Format::number($quote['days'])]) : __('About :amount back for the :days days left', ['amount' => Format::money(-$quote['amount']), 'days' => Format::number($quote['days'])]) }}
                                    @endif
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('package_id')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            </fieldset>
            <x-form.input name="note" :label="__('Note (optional)')" :placeholder="__('e.g. Please change from next month')" />
            <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> {{ __('Send request') }}</button>
            <p class="small text-body-secondary mt-2">{{ __('Nothing changes until the office approves. The price difference for the rest of this month goes on your next bill.') }}</p>
        </form>
    @endif

    @if ($history->isNotEmpty())
        <h2 class="fs-6 fw-semibold mt-4 mb-2">{{ __('Earlier requests') }}</h2>
        <div class="list-group collector-list">
            @foreach ($history as $request)
                <div class="list-group-item">
                    <div class="d-flex justify-content-between gap-2"><span>{{ $request->toPackage->localName() }}</span>{!! Html::badge($request->status, $request->statusLabel()) !!}</div>
                    <div class="small text-body-secondary">{{ Format::date($request->created_at) }}@if ($request->reject_reason) · {{ $request->reject_reason }}@endif</div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
