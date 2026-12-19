@extends('layouts.field', ['fieldApp' => 'technician'])
@php
    use App\Modules\Support\Models\Ticket;
    use App\Support\Format;
    use App\Support\Html;
    $subscriber = $ticket->subscriber;
    $phone = $ticket->contactPhone();
    $address = $subscriber->address ?? null;
@endphp
@section('title', $ticket->number)
@section('back', route('technician.tickets'))

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex align-items-start gap-2 mb-2">
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold fs-5">{{ $ticket->subject }}</div>
                    <div class="small text-body-secondary">{{ $ticket->category?->localName() }} · {{ __(Ticket::PRIORITIES[$ticket->priority] ?? $ticket->priority) }}</div>
                </div>
                {!! Html::badge($ticket->status, __(Ticket::STATUSES[$ticket->status] ?? $ticket->status)) !!}
            </div>
            @if ($ticket->isActive() && $ticket->sla_due_at)
                <div @class(['small mb-2', 'text-danger fw-medium' => $ticket->isOverdue()])><i class="bi bi-alarm me-1"></i>{{ __('Fix by :time', ['time' => Format::dateTime($ticket->sla_due_at)]) }}</div>
            @endif
            @if ($ticket->description)
                <p class="small text-prewrap mb-0">{{ $ticket->description }}</p>
            @endif
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="fw-medium">{{ $ticket->contactName() }}</div>
            <div class="small text-body-secondary mb-2">
                @if ($subscriber){{ $subscriber->code }} · {{ $subscriber->package?->localName() }} · <code>{{ $subscriber->pppoe_username }}</code>@endif
            </div>
            @if ($address)
                <div class="small mb-2"><i class="bi bi-geo-alt me-1"></i>{{ $address }}</div>
            @endif
            <div class="d-flex gap-2">
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="btn btn-white flex-fill"><i class="bi bi-telephone"></i> {{ __('Call') }}</a>
                @endif
                @if ($address)
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($address) }}" target="_blank" rel="noopener" class="btn btn-white flex-fill"><i class="bi bi-map"></i> {{ __('Map') }}</a>
                @endif
            </div>
        </div>
    </div>

    @if ($subscriber && $ticket->isActive() && auth()->user()->can('inventory.use') && app(\App\Modules\Core\Services\ModuleRegistry::class)->isEnabled('inventory'))
        <a href="{{ route('technician.stock.use', ['subscriber' => $subscriber->id, 'ticket' => $ticket->id]) }}" class="btn btn-white w-100 mb-3"><i class="bi bi-box-seam"></i> {{ __('Record equipment used') }}</a>
    @endif

    @if ($ticket->status !== Ticket::STATUS_CLOSED)
        <form method="POST" action="{{ route('technician.progress', $ticket) }}" enctype="multipart/form-data" class="card mb-3" novalidate>
            @csrf
            <div class="card-body">
                <h2 class="fs-6 fw-semibold mb-3">{{ __('Update') }}</h2>
                <div class="btn-group w-100 mb-3 flex-wrap" role="group" aria-label="{{ __('Status') }}">
                    @foreach ($statuses as $value => $label)
                        <input type="radio" class="btn-check" name="status" id="s-{{ $value }}" value="{{ $value }}" @checked(old('status', in_array($ticket->status, array_keys($statuses), true) ? $ticket->status : null) === $value)>
                        <label class="btn btn-outline-primary" for="s-{{ $value }}">{{ $label }}</label>
                    @endforeach
                </div>
                @error('status') <div class="invalid-feedback d-block mb-2">{{ $message }}</div> @enderror
                <x-form.textarea name="note" :label="__('Note')" rows="3" :placeholder="__('What was found or done')" />
                <div class="mb-3">
                    <label class="form-label" for="f-photos">{{ __('Photos') }}</label>
                    <input type="file" name="photos[]" id="f-photos" class="form-control @error('photos.*') is-invalid @enderror" multiple accept="image/*" capture="environment">
                    <div class="form-text">{{ __('Up to 5 photos, 5 MB each.') }}</div>
                    @error('photos.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> {{ __('Save update') }}</button>
            </div>
        </form>
    @endif

    <div class="card">
        <div class="card-body">
            <h2 class="fs-6 fw-semibold mb-3">{{ __('History') }}</h2>
            @include('support.partials.timeline')
        </div>
    </div>
@endsection
