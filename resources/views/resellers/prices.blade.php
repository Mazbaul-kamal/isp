@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Package prices'))

@section('content')
    <x-page-header :title="__('Package prices')" :description="__('Leave the wholesale price blank to use the package price less :rate% commission.', ['rate' => Format::number((float) $reseller->commission_rate, 2)])"
        :breadcrumbs="[__('Resellers') => route('resellers.index'), (string) $reseller->code => route('resellers.show', $reseller), __('Package prices') => null]" />

    <form method="POST" action="{{ route('resellers.prices.update', $reseller) }}" novalidate>
        @csrf
        @method('PUT')
        <x-card flush>
            @if ($prices->isEmpty())
                <x-empty-state icon="tags" :title="__('No active packages')" :text="__('Add packages under Network → Packages first.')" />
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Package') }}</th>
                                <th scope="col" class="text-end">{{ __('Package price') }}</th>
                                <th scope="col" class="text-end">{{ __('Default wholesale') }}</th>
                                <th scope="col">{{ __('Wholesale price') }}</th>
                                <th scope="col">{{ __('Retail price') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($prices as $row)
                                @php
                                    $package = $row['package'];
                                    $own = $custom->get($package->id);
                                    $default = round((float) $package->price * (1 - (float) $reseller->commission_rate / 100), 2);
                                @endphp
                                <tr>
                                    <td><span class="fw-medium">{{ $package->localName() }}</span><div class="small text-body-secondary">{{ $package->speedLabel() }}</div></td>
                                    <td class="text-end text-nowrap">{{ Format::money($package->price) }}</td>
                                    <td class="text-end text-nowrap text-body-secondary">{{ Format::money($default) }}</td>
                                    <td class="price-input-cell">
                                        <label class="visually-hidden" for="w-{{ $package->id }}">{{ __('Wholesale price') }}</label>
                                        <input type="number" step="0.01" min="0" id="w-{{ $package->id }}" name="prices[{{ $package->id }}][wholesale_price]"
                                            value="{{ old('prices.'.$package->id.'.wholesale_price', $own?->wholesale_price) }}" placeholder="{{ number_format($default, 2, '.', '') }}"
                                            class="form-control form-control-sm @error('prices.'.$package->id.'.wholesale_price') is-invalid @enderror">
                                        @error('prices.'.$package->id.'.wholesale_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </td>
                                    <td class="price-input-cell">
                                        <label class="visually-hidden" for="r-{{ $package->id }}">{{ __('Retail price') }}</label>
                                        <input type="number" step="0.01" min="0" id="r-{{ $package->id }}" name="prices[{{ $package->id }}][retail_price]"
                                            value="{{ old('prices.'.$package->id.'.retail_price', $own?->retail_price) }}" placeholder="{{ number_format((float) $package->price, 2, '.', '') }}"
                                            class="form-control form-control-sm @error('prices.'.$package->id.'.retail_price') is-invalid @enderror">
                                        @error('prices.'.$package->id.'.retail_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
        <p class="small text-body-secondary mt-2">{{ __('Retail price is only a suggestion shown in the reseller panel. Your customer bills always use the package price.') }}</p>

        <div class="d-flex justify-content-end gap-2 mt-3">
            <a href="{{ route('resellers.show', $reseller) }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Save prices') }}</button>
        </div>
    </form>
@endsection
