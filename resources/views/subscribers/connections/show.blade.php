@extends('layouts.app')
@php
    use App\Support\Format;
    use App\Modules\Subscribers\Models\ConnectionRequest;
    use App\Modules\Subscribers\DataTables\ConnectionRequestDataTable;
    $current = $connection->stageIndex();
    $cancelled = $connection->stage === ConnectionRequest::CANCELLED;
    $canManage = auth()->user()->can('connections.manage');
@endphp
@section('title', $connection->number)

@section('content')
    <x-page-header :title="$connection->number.' · '.$connection->name" :breadcrumbs="[__('New Connections') => route('connections.index'), $connection->number => null]">
        <x-slot:actions>
            @if ($canManage && $connection->isOpen())
                <a href="{{ route('connections.edit', $connection) }}" class="btn btn-white"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                <button type="button" class="btn btn-white text-danger" data-bs-toggle="collapse" data-bs-target="#cancel-form" aria-expanded="false"><i class="bi bi-x-circle"></i> {{ __('Cancel request') }}</button>
            @endif
            @if ($canManage && $connection->stage !== 'done')
                <form method="POST" action="{{ route('connections.destroy', $connection) }}" data-confirm="{{ __('Delete request :number?', ['number' => $connection->number]) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-white text-danger"><i class="bi bi-trash"></i><span class="visually-hidden">{{ __('Delete') }}</span></button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card class="mb-4">
        @if ($cancelled)
            <div class="d-flex align-items-center gap-2">
                {!! ConnectionRequestDataTable::stageBadge($connection) !!}
                <span class="small">{{ $connection->cancel_reason }}</span>
            </div>
        @else
            <ol class="stage-steps">
                @foreach (ConnectionRequest::STAGES as $key => $label)
                    <li class="stage-step {{ $loop->index < $current || $connection->stage === 'done' ? 'done' : ($loop->index === $current + 1 ? 'current' : '') }}">{{ __($label) }}</li>
                @endforeach
            </ol>
        @endif
    </x-card>

    @if ($canManage && $connection->isOpen())
        <div class="collapse mb-4" id="cancel-form">
            <x-card :title="__('Cancel request')">
                <form method="POST" action="{{ route('connections.step', [$connection, 'cancel']) }}" class="row g-2 align-items-end" novalidate>
                    @csrf
                    <x-form.input name="cancel_reason" :label="__('Reason')" required class="col-md-9 mb-0" />
                    <div class="col-md-3"><button type="submit" class="btn btn-danger w-100">{{ __('Cancel request') }}</button></div>
                </form>
            </x-card>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <x-card :title="__('Applicant')">
                <dl class="row small mb-0 detail-list">
                    <dt class="col-5">{{ __('Name') }}</dt><dd class="col-7">{{ $connection->name }}</dd>
                    <dt class="col-5">{{ __('Mobile') }}</dt><dd class="col-7"><a href="tel:{{ $connection->phone }}">{{ Format::digits($connection->phone) }}</a></dd>
                    <dt class="col-5">{{ __('Address') }}</dt><dd class="col-7">{{ $connection->address }}</dd>
                    <dt class="col-5">{{ __('Zone') }}</dt><dd class="col-7">{{ $connection->zone?->localName() ?? '—' }}</dd>
                    <dt class="col-5">{{ __('Package wanted') }}</dt><dd class="col-7">{{ $connection->package?->localName() ?? '—' }}</dd>
                    <dt class="col-5">{{ __('Received via') }}</dt><dd class="col-7">{{ __(ConnectionRequest::SOURCES[$connection->source] ?? $connection->source) }} · {{ Format::date($connection->created_at) }}</dd>
                    <dt class="col-5">{{ __('Connection charge') }}</dt><dd class="col-7">{{ Format::money($connection->connection_charge) }}@if ((float) $connection->charge_paid > 0) · {{ __('Received :amount', ['amount' => Format::money($connection->charge_paid)]) }}@endif</dd>
                    @if ($connection->notes)
                        <dt class="col-5">{{ __('Notes') }}</dt><dd class="col-7">{{ $connection->notes }}</dd>
                    @endif
                    @if ($connection->survey_note)
                        <dt class="col-5">{{ __('Survey note') }}</dt><dd class="col-7">{{ $connection->survey_note }}</dd>
                    @endif
                    @if ($connection->technician)
                        <dt class="col-5">{{ __('Technician') }}</dt><dd class="col-7">{{ $connection->technician->name }}@if ($connection->scheduled_at) · {{ Format::dateTime($connection->scheduled_at) }}@endif</dd>
                    @endif
                    @if ($connection->installation_note)
                        <dt class="col-5">{{ __('Installation note') }}</dt><dd class="col-7">{{ $connection->installation_note }}</dd>
                    @endif
                    @if ($connection->subscriber)
                        <dt class="col-5">{{ __('Subscriber') }}</dt><dd class="col-7"><a href="{{ route('subscribers.show', $connection->subscriber) }}">{{ $connection->subscriber->code }} · {{ $connection->subscriber->name }}</a></dd>
                    @endif
                </dl>
            </x-card>
        </div>

        <div class="col-lg-7">
            @if ($canManage && $connection->isOpen())
                @if ($connection->stage === 'request')
                    <x-card :title="__('Survey result')" :subtitle="__('Can a line reach this address?')" class="mb-4">
                        <form method="POST" action="{{ route('connections.step', [$connection, 'survey']) }}" novalidate>
                            @csrf
                            <div class="mb-3 d-flex gap-3">
                                <div class="form-check"><input class="form-check-input" type="radio" name="feasible" id="feasible-yes" value="1" checked><label class="form-check-label" for="feasible-yes">{{ __('Feasible') }}</label></div>
                                <div class="form-check"><input class="form-check-input" type="radio" name="feasible" id="feasible-no" value="0"><label class="form-check-label" for="feasible-no">{{ __('Not feasible (closes the request)') }}</label></div>
                            </div>
                            <x-form.textarea name="survey_note" :label="__('Survey note')" rows="2" :help="__('Nearest box, cable length, anything the installer should know.')" />
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Save survey') }}</button>
                        </form>
                    </x-card>
                @endif

                @if (in_array($connection->stage, ['request', 'survey'], true))
                    <x-card :title="__('Installation team')" class="mb-4">
                        <form method="POST" action="{{ route('connections.step', [$connection, 'assign']) }}" class="row g-2 align-items-end" novalidate>
                            @csrf
                            <x-form.select name="technician_id" :label="__('Technician')" :options="$technicians" :value="$connection->technician_id" :placeholder="__('Select')" required class="col-md-5 mb-0" />
                            <x-form.input name="scheduled_at" :label="__('Installation time')" :value="$connection->scheduled_at?->format('Y-m-d H:i')" data-datepicker="datetime" required class="col-md-4 mb-0" />
                            <div class="col-md-3"><button type="submit" class="btn btn-white w-100">{{ __('Assign') }}</button></div>
                        </form>
                    </x-card>
                @endif

                @if ($connection->stage === 'survey')
                    <x-card :title="__('Installation done')" class="mb-4">
                        <form method="POST" action="{{ route('connections.step', [$connection, 'install']) }}" novalidate>
                            @csrf
                            <x-form.textarea name="installation_note" :label="__('Installation note')" rows="2" :help="__('Box, port, ONU serial and cable used.')" />
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Mark installed') }}</button>
                        </form>
                    </x-card>
                @endif

                @if ($connection->stage === 'installation')
                    <x-card :title="__('Connection charge')" class="mb-4">
                        <form method="POST" action="{{ route('connections.step', [$connection, 'charge']) }}" class="row g-2 align-items-end" novalidate>
                            @csrf
                            <x-form.input name="connection_charge" type="number" min="0" step="0.01" :label="__('Connection charge')" :value="$connection->connection_charge" required class="col-md-4 mb-0" />
                            <x-form.input name="charge_paid" type="number" min="0" step="0.01" :label="__('Amount received')" :value="$connection->connection_charge" required class="col-md-4 mb-0" />
                            <div class="col-md-4"><button type="submit" class="btn btn-primary w-100">{{ __('Save charge') }}</button></div>
                        </form>
                        <div class="form-text">{{ __('Any unpaid part is added to the first bill.') }}</div>
                    </x-card>
                @endif

                @if ($connection->stage === 'charge')
                    @can('subscribers.create')
                        <x-card class="mb-4">
                            <x-empty-state icon="person-check" :title="__('Ready to activate')" :text="__('Create the subscriber with PPPoE account and documents. The request closes when it is saved.')">
                                <a href="{{ route('subscribers.create', ['connection_request' => $connection->id]) }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('Create subscriber') }}</a>
                            </x-empty-state>
                        </x-card>
                    @endcan
                @endif
            @elseif ($connection->stage === 'done')
                <x-card>
                    <x-empty-state icon="check-circle" :title="__('Connection completed')" :text="$connection->completed_at ? Format::dateTime($connection->completed_at) : null" />
                </x-card>
            @endif
        </div>
    </div>
@endsection
