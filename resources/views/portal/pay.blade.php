@extends('layouts.portal')
@php use App\Support\Format; $suggested = request('amount', $outstanding > 0 ? $outstanding : $monthly); @endphp
@section('title', __('Pay'))

@section('content')
    <div class="card mb-3">
        <div class="card-body d-flex justify-content-between align-items-center">
            <span class="text-body-secondary">{{ __('Due now') }}</span>
            <span class="fs-4 fw-semibold">{{ Format::money($outstanding) }}</span>
        </div>
    </div>

    @if ($wallets === [])
        <x-empty-state icon="wallet2" :title="__('Online payment is not set up')" :text="__('Please pay at the office or to our collector.')" />
    @else
        <form method="POST" action="{{ route('portal.pay.store') }}" class="card" novalidate x-data="{ method: '{{ old('method', array_key_first($wallets)) }}' }">
            @csrf
            <div class="card-body">
                <h2 class="fs-6 fw-semibold">{{ __('1. Send the money') }}</h2>
                <div class="btn-group w-100 mb-2" role="group" aria-label="{{ __('Paid with') }}">
                    @foreach ($wallets as $key => $wallet)
                        <input type="radio" class="btn-check" name="method" id="m-{{ $key }}" value="{{ $key }}" x-model="method">
                        <label class="btn btn-outline-primary" for="m-{{ $key }}">{{ $wallet['label'] }}</label>
                    @endforeach
                </div>
                @error('method')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @foreach ($wallets as $key => $wallet)
                    <div class="portal-wallet mb-3" x-show="method === '{{ $key }}'" @if (! $loop->first) x-cloak @endif>
                        <div class="small text-body-secondary">{{ __(':wallet number', ['wallet' => $wallet['label']]) }}</div>
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <span class="fs-4 fw-semibold font-monospace">{{ $wallet['number'] }}</span>
                            <button type="button" class="btn btn-sm btn-white" @click="navigator.clipboard?.writeText('{{ $wallet['number'] }}')"><i class="bi bi-copy"></i> {{ __('Copy') }}</button>
                        </div>
                    </div>
                @endforeach
                @if (setting('portal.payment_note'))
                    <p class="small text-prewrap">{{ setting('portal.payment_note') }}</p>
                @endif
                <p class="small text-body-secondary">{{ __('Write your customer ID :code as the reference.', ['code' => \Illuminate\Support\Facades\Auth::guard('subscriber')->user()?->code]) }}</p>

                <h2 class="fs-6 fw-semibold mt-4">{{ __('2. Tell us the transaction') }}</h2>
                <x-form.input name="amount" type="text" inputmode="decimal" :label="__('Amount sent (৳)')" :value="$suggested > 0 ? (string) $suggested : ''" required />
                <x-form.input name="trx_id" :label="__('Transaction ID')" required autocomplete="off" placeholder="9A7B6C5D4E" :help="__('From the confirmation SMS of your wallet.')" />
                <x-form.input name="sender_number" type="tel" inputmode="numeric" :label="__('Sent from number')" required placeholder="01XXXXXXXXX" />
                <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> {{ __('Submit payment') }}</button>
                <p class="small text-body-secondary mt-2 mb-0">{{ __('We check every transaction before it counts. You get an SMS when it is confirmed.') }}</p>
            </div>
        </form>
    @endif
@endsection
