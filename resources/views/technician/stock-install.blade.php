@extends('layouts.field', ['fieldApp' => 'technician'])
@php use App\Support\Format; @endphp
@section('title', __('Use on site'))
@section('back', $ticket ? route('technician.ticket', $ticket) : route('technician.stock'))

@section('content')
    @if ($holdings->isEmpty())
        <x-empty-state icon="box-seam" :title="__('You are not carrying any stock')" :text="__('Collect stock from the store first.')" />
    @else
        <form method="POST" action="{{ route('technician.stock.install') }}" class="card" novalidate x-data="{ item: '{{ old('item_id', $holdings->first()->item_id) }}' }">
            @csrf
            @if ($ticket)
                <input type="hidden" name="ticket" value="{{ $ticket }}">
            @endif
            <div class="card-body">
                <p class="small text-body-secondary">{{ __('Record what you fitted at the customer. It leaves your stock and shows on the customer profile.') }}</p>
                <x-form.select name="subscriber_id" :label="__('Subscriber')" :placeholder="__('Type to search…')" :data-remote="route('subscribers.lookup')"
                    :options="$subscriber ? [$subscriber->id => $subscriber->code.' · '.$subscriber->name] : []" :value="$subscriber?->id" required />

                <div class="mb-3">
                    <label for="f-item_id" class="form-label">{{ __('Item') }}<span class="required" aria-hidden="true">*</span></label>
                    <select name="item_id" id="f-item_id" class="form-select @error('item_id') is-invalid @enderror" x-model="item" required>
                        @foreach ($holdings as $holding)
                            <option value="{{ $holding->item_id }}">{{ $holding->item->localName() }} ({{ Format::number($holding->qty) }} {{ $holding->item->unitLabel() }})</option>
                        @endforeach
                    </select>
                    @error('item_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @foreach ($holdings as $holding)
                    <div x-show="item === '{{ $holding->item_id }}'" @if (! $loop->first) x-cloak @endif>
                        @if ($holding->item->track_serial)
                            <fieldset class="mb-3">
                                <legend class="form-label fs-6">{{ __('Serials') }}<span class="required" aria-hidden="true">*</span></legend>
                                @foreach ($serials->get($holding->item_id, collect()) as $serial)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="serials[]" value="{{ $serial->id }}" id="sn-{{ $serial->id }}" :disabled="item !== '{{ $holding->item_id }}'" @checked(in_array((string) $serial->id, (array) old('serials', []), true))>
                                        <label class="form-check-label font-monospace" for="sn-{{ $serial->id }}">{{ $serial->label() }}</label>
                                    </div>
                                @endforeach
                                @error('serials')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </fieldset>
                        @else
                            <div class="mb-3">
                                <label for="qty-{{ $holding->item_id }}" class="form-label">{{ __('Quantity (:unit)', ['unit' => $holding->item->unitLabel()]) }}<span class="required" aria-hidden="true">*</span></label>
                                <input type="number" inputmode="numeric" min="1" max="{{ $holding->qty }}" name="qty" id="qty-{{ $holding->item_id }}" value="{{ old('qty') }}" class="form-control @error('qty') is-invalid @enderror" :disabled="item !== '{{ $holding->item_id }}'">
                                @error('qty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endif
                    </div>
                @endforeach

                <x-form.input name="note" :label="__('Note')" />
                <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-check-lg"></i> {{ __('Record') }}</button>
            </div>
        </form>
    @endif
@endsection
