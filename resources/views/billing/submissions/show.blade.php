@extends('layouts.app')
@php
    use App\Support\Format;
    use App\Support\Html;
    use App\Modules\Billing\Models\CollectorSubmission;
@endphp
@section('title', __('Submission').' '.$submission->number)

@section('content')
    <x-page-header :title="__('Submission').' '.$submission->number" :breadcrumbs="[__('Cash Submissions') => route('submissions.index'), $submission->number => null]">
        @if ($submission->isPending())
            <x-slot:actions>
                <button type="button" class="btn btn-success" data-remote-offcanvas="{{ route('submissions.receive.form', $submission) }}"><i class="bi bi-check-lg"></i> {{ __('Receive cash') }}</button>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="row g-4">
        <div class="col-xl-4">
            <x-card>
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="small text-body-secondary">{{ __('Amount') }}</div>
                        <div class="fs-3 fw-semibold">{{ Format::money($submission->amount) }}</div>
                    </div>
                    {!! Html::badge($submission->isPending() ? 'pending' : 'verified', __(CollectorSubmission::STATUSES[$submission->status])) !!}
                </div>
                <dl class="row small mb-0 detail-list">
                    <dt class="col-5">{{ __('Collector') }}</dt><dd class="col-7">{{ $submission->collector->name ?? '—' }}</dd>
                    <dt class="col-5">{{ __('Submitted') }}</dt><dd class="col-7">{{ Format::dateTime($submission->created_at) }}</dd>
                    @if ($submission->note)
                        <dt class="col-5">{{ __('Note') }}</dt><dd class="col-7">{{ $submission->note }}</dd>
                    @endif
                    @if (! $submission->isPending())
                        <dt class="col-5">{{ __('Received') }}</dt>
                        <dd class="col-7">
                            {{ Format::money($submission->received_amount) }}
                            @if ($submission->difference() != 0)
                                <div class="{{ $submission->difference() < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $submission->difference() < 0 ? __('Short :amount', ['amount' => Format::money(abs($submission->difference()))]) : __('Extra :amount', ['amount' => Format::money($submission->difference())]) }}
                                </div>
                            @endif
                        </dd>
                        <dt class="col-5">{{ __('Received by') }}</dt><dd class="col-7">{{ $submission->receiver->name ?? '—' }} · {{ Format::dateTime($submission->received_at) }}</dd>
                        @if ($submission->receive_note)
                            <dt class="col-5">{{ __('Note') }}</dt><dd class="col-7">{{ $submission->receive_note }}</dd>
                        @endif
                    @endif
                </dl>
            </x-card>
        </div>
        <div class="col-xl-8">
            <x-card flush :title="__('Payments in this submission')">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th scope="col">{{ __('Receipt') }}</th><th scope="col">{{ __('Subscriber') }}</th><th scope="col" class="text-end">{{ __('Amount') }}</th></tr></thead>
                        <tbody>
                            @foreach ($submission->payments as $payment)
                                <tr>
                                    <td>{{ $payment->receipt_no }}<div class="small text-body-secondary">{{ Format::dateTime($payment->collected_at) }}</div></td>
                                    <td>@if ($payment->subscriber)<a href="{{ route('subscribers.show', $payment->subscriber) }}">{{ $payment->subscriber->name }}</a> <span class="small text-body-secondary">{{ $payment->subscriber->code }}</span>@else — @endif</td>
                                    <td class="text-end text-nowrap">{{ Format::money($payment->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </div>
@endsection
