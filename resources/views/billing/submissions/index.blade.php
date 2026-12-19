@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Cash Submissions'))

@section('content')
    <x-page-header :title="bi('Cash Submissions')" :description="__('Collectors hand their cash to the office here. Count it and record what you got; any difference is kept on record.')"
        :breadcrumbs="[__('Payments') => route('payments.index'), __('Cash Submissions') => null]" />

    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <x-stat-card :label="__('Submitted, waiting to be counted')" :value="Format::money($waiting)" icon="safe" tone="warning"
                :href="route('submissions.index', ['filters' => ['status' => 'pending']])" />
        </div>
        <div class="col-lg-8">
            <x-card flush :title="__('Cash still with collectors')">
                @if ($inHand->isEmpty())
                    <div class="card-body small text-body-secondary">{{ __('No collector is holding cash right now.') }}</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th scope="col">{{ __('Collector') }}</th><th scope="col" class="text-end">{{ __('Payments') }}</th><th scope="col" class="text-end">{{ __('Amount') }}</th></tr></thead>
                            <tbody>
                                @foreach ($inHand as $row)
                                    <tr>
                                        <td>{{ $row['name'] }}</td>
                                        <td class="text-end">{{ Format::number($row['payments']) }}</td>
                                        <td class="text-end text-nowrap fw-medium">{{ Format::money($row['total']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    <x-data-table :table="$table" :url="route('submissions.index')" />
@endsection
