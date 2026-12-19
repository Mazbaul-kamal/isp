@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Price List'))

@section('content')
    <x-page-header :title="bi('Price List')" :description="__('What each package costs you, and the price you can charge your customer.')"
        :breadcrumbs="[__('Reseller Panel') => route('reseller.home'), __('Price List') => null]" />

    <x-card flush>
        @if ($prices->isEmpty())
            <x-empty-state icon="tags" :title="__('No packages available')" />
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Package') }}</th>
                            <th scope="col">{{ __('Speed') }}</th>
                            <th scope="col" class="text-end">{{ __('Your price') }}</th>
                            <th scope="col" class="text-end">{{ __('Customer price') }}</th>
                            <th scope="col" class="text-end">{{ __('Your margin') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($prices as $row)
                            <tr>
                                <td class="fw-medium">{{ $row['package']->localName() }}</td>
                                <td>{{ $row['package']->speedLabel() }}</td>
                                <td class="text-end text-nowrap fw-semibold">{{ Format::money($row['wholesale']) }}</td>
                                <td class="text-end text-nowrap">{{ Format::money($row['retail']) }}</td>
                                <td class="text-end text-nowrap text-success">{{ Format::money($row['margin']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection
