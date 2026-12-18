@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Billing Runs'))

@section('content')
    <x-page-header :title="bi('Billing Runs')" :description="__('Billing runs every night at 12:30 AM: new bills, reminders, then disconnection of overdue lines.')" :breadcrumbs="[__('Invoices') => route('invoices.index'), __('Billing Runs') => null]">
        <x-slot:actions>
            <form method="POST" action="{{ route('billing-runs.store') }}" data-confirm="{{ __('Run billing now? Due bills are created, reminders are sent and overdue lines are disconnected.') }}">
                @csrf
                <button type="submit" class="btn btn-primary"><i class="bi bi-play-circle"></i> {{ __('Run billing now') }}</button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="alert alert-info small d-flex gap-2">
        <i class="bi bi-info-circle"></i>
        <div>
            {{ setting('billing.cycle') === 'fixed_date'
                ? __('Everyone is billed on day :day of the month. New lines pay pro-rata for their first month.', ['day' => Format::number(setting('billing.fixed_day', 1))])
                : __('Each subscriber is billed on their own billing day (the day they were connected).') }}
            {{ __('Grace days: :days.', ['days' => Format::number(setting('billing.grace_days', 3))]) }}
            {{ setting('billing.auto_disconnect', true) ? __('Overdue lines are disconnected automatically.') : __('Automatic disconnection is off.') }}
            @can('settings.view')<a href="{{ route('settings.edit', 'billing') }}">{{ __('Change in Settings') }}</a>@endcan
        </div>
    </div>

    <x-card flush>
        @if ($runs->isEmpty())
            <x-empty-state icon="calendar-check" :title="__('No billing runs yet')" :text="__('The first run happens tonight, or start one now.')" />
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Time') }}</th>
                            <th scope="col">{{ __('Started by') }}</th>
                            <th scope="col" class="text-end">{{ __('New bills') }}</th>
                            <th scope="col" class="text-end">{{ __('Amount') }}</th>
                            <th scope="col" class="text-end">{{ __('Reminders') }}</th>
                            <th scope="col" class="text-end">{{ __('Disconnected') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr>
                                <td>{{ Format::dateTime($run->created_at) }}</td>
                                <td class="small">{{ $run->trigger === 'manual' ? ($run->user->name ?? __('Manual')) : __('Automatic') }}</td>
                                <td class="text-end">{{ Format::number($run->invoices_created) }}</td>
                                <td class="text-end">{{ Format::money($run->amount) }}</td>
                                <td class="text-end">{{ Format::number($run->reminders_sent) }}</td>
                                <td class="text-end {{ $run->disconnected ? 'text-danger fw-medium' : '' }}">{{ Format::number($run->disconnected) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($runs->hasPages())
                <div class="card-footer">{{ $runs->links() }}</div>
            @endif
        @endif
    </x-card>
@endsection
