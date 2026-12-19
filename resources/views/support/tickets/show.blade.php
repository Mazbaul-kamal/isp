@extends('layouts.app')
@php
    use App\Modules\Support\DataTables\TicketDataTable;
    use App\Modules\Support\Models\Ticket;
    use App\Support\Format;
    use App\Support\Html;
    $subscriber = $ticket->subscriber;
@endphp
@section('title', $ticket->number.' · '.$ticket->subject)

@section('content')
    <x-page-header :title="$ticket->subject" :description="$ticket->number.' · '.__(Ticket::CHANNELS[$ticket->channel] ?? $ticket->channel).' · '.Format::dateTime($ticket->created_at)"
        :breadcrumbs="[__('Tickets') => route('tickets.index'), (string) $ticket->number => null]">
        <x-slot:actions>
            @can('tickets.update')
                <button type="button" class="btn btn-white" data-remote-offcanvas="{{ route('tickets.edit', $ticket) }}"><i class="bi bi-pencil"></i> {{ __('Edit') }}</button>
            @endcan
            @if ($ticket->isActive())
                @can('tickets.assign')
                    <button type="button" class="btn btn-primary" data-remote-offcanvas="{{ route('tickets.assign.form', $ticket) }}"><i class="bi bi-person-check"></i> {{ $ticket->assignee ? __('Reassign') : __('Assign') }}</button>
                @endcan
            @endif
            @can('tickets.delete')
                <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" data-confirm="{{ __('Delete ticket :number?', ['number' => $ticket->number]) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-white text-danger"><i class="bi bi-trash"></i><span class="visually-hidden">{{ __('Delete') }}</span></button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($ticket->isOverdue())
        <div class="alert alert-danger d-flex gap-2" role="alert"><i class="bi bi-alarm"></i><div>{{ __('Past its SLA since :time.', ['time' => Format::dateTime($ticket->sla_due_at)]) }}</div></div>
    @endif

    <div class="row g-4">
        <div class="col-xl-4">
            <x-card :title="__('Ticket')" class="mb-4">
                <dl class="row small mb-0 detail-list">
                    <dt class="col-5">{{ __('Status') }}</dt><dd class="col-7">{!! Html::badge($ticket->status, __(Ticket::STATUSES[$ticket->status] ?? $ticket->status)) !!}</dd>
                    <dt class="col-5">{{ __('Priority') }}</dt><dd class="col-7">{!! Html::badge($ticket->priority, __(Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority)) !!}</dd>
                    <dt class="col-5">{{ __('Category') }}</dt><dd class="col-7">{{ $ticket->category?->localName() ?? '—' }}</dd>
                    <dt class="col-5">{{ __('Assigned to') }}</dt><dd class="col-7">{{ $ticket->assignee->name ?? __('Unassigned') }}</dd>
                    <dt class="col-5">{{ __('SLA') }}</dt><dd class="col-7">{!! TicketDataTable::slaLabel($ticket) !!}</dd>
                    @if ($ticket->first_response_at)
                        <dt class="col-5">{{ __('First response') }}</dt><dd class="col-7">{{ Format::dateTime($ticket->first_response_at) }}</dd>
                    @endif
                    @if ($ticket->resolved_at)
                        <dt class="col-5">{{ __('Resolved') }}</dt><dd class="col-7">{{ Format::dateTime($ticket->resolved_at) }}</dd>
                    @endif
                    <dt class="col-5">{{ __('Opened by') }}</dt><dd class="col-7">{{ $ticket->creator->name ?? __('Customer') }}</dd>
                </dl>
            </x-card>

            <x-card :title="__('Customer')" class="mb-4">
                <div class="fw-medium">
                    @if ($subscriber)
                        @can('subscribers.view')<a href="{{ route('subscribers.show', [$subscriber, 'tab' => 'tickets']) }}">{{ $subscriber->name }}</a>@else{{ $subscriber->name }}@endcan
                    @else
                        {{ $ticket->contact_name }} <span class="badge text-bg-light border">{{ __('Not a subscriber') }}</span>
                    @endif
                </div>
                @if ($phone = $ticket->contactPhone())
                    <a href="tel:{{ $phone }}" class="d-inline-block small mt-1"><i class="bi bi-telephone me-1"></i>{{ Format::digits($phone) }}</a>
                @endif
                @if ($subscriber)
                    <dl class="row small mb-0 mt-2 detail-list">
                        <dt class="col-5">{{ __('ID') }}</dt><dd class="col-7">{{ $subscriber->code }}</dd>
                        <dt class="col-5">{{ __('Status') }}</dt><dd class="col-7">{!! Html::badge($subscriber->status) !!}</dd>
                        <dt class="col-5">{{ __('Package') }}</dt><dd class="col-7">{{ $subscriber->package?->localName() ?? '—' }}</dd>
                        <dt class="col-5">{{ __('Address') }}</dt><dd class="col-7">{{ $subscriber->address }}</dd>
                        <dt class="col-5">{{ __('PPPoE username') }}</dt><dd class="col-7"><code>{{ $subscriber->pppoe_username ?: '—' }}</code></dd>
                    </dl>
                @endif
                <div class="small text-body-secondary mt-2"><i class="bi bi-geo-alt me-1"></i>{{ $ticket->zone?->localName() ?? '—' }}</div>
            </x-card>

            @if ($others->isNotEmpty())
                <x-card flush :title="__('Other tickets of this customer')">
                    <div class="list-group list-group-flush">
                        @foreach ($others as $other)
                            <a href="{{ route('tickets.show', $other) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2 small">
                                <span class="text-truncate">{{ $other->number }} · {{ $other->subject }}</span>
                                {!! Html::badge($other->status, __(Ticket::STATUSES[$other->status] ?? $other->status)) !!}
                            </a>
                        @endforeach
                    </div>
                </x-card>
            @endif
        </div>

        <div class="col-xl-8">
            @can('tickets.update')
                <x-card :title="__('Add update')" class="mb-4">
                    <form method="POST" action="{{ route('tickets.progress', $ticket) }}" enctype="multipart/form-data" novalidate>
                        @csrf
                        <div class="row">
                            <x-form.select name="status" :label="__('Status')" :options="collect(Ticket::STATUSES)->map(fn ($s) => __($s))->all()" :value="$ticket->status" :tom="false" class="col-md-4 mb-3" />
                            <x-form.textarea name="note" :label="__('Note')" rows="2" :placeholder="__('What was found or done')" class="col-md-8 mb-3" />
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="f-photos">{{ __('Photos') }}</label>
                            <input type="file" name="photos[]" id="f-photos" multiple accept="image/jpeg,image/png,image/webp" data-filepond data-max-files="5" data-max-size="5MB">
                            @error('photos.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> {{ __('Save update') }}</button>
                        </div>
                    </form>
                </x-card>
            @endcan

            <x-card :title="__('History')">
                @if ($ticket->description)
                    <p class="text-prewrap mb-4">{{ $ticket->description }}</p>
                @endif
                @include('support.partials.timeline')
            </x-card>
        </div>
    </div>
@endsection
