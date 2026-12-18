@extends('layouts.app')
@php use App\Support\Format; use App\Modules\Subscribers\Models\Subscriber; @endphp
@section('title', __('Subscribers'))

@section('content')
    <x-page-header :title="bi('Subscribers')" :description="__('Everyone connected to your network, with package, router account and status.')" :breadcrumbs="[__('Subscribers') => null]">
        <x-slot:actions>
            @can('subscribers.import')
                <a href="{{ route('subscriber-imports.create') }}" class="btn btn-white"><i class="bi bi-cloud-upload"></i> {{ __('Import') }}</a>
            @endcan
            @can('subscribers.create')
                <a href="{{ route('subscribers.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('Add subscriber') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3 mb-4">
        @foreach ([
            ['active', 'wifi', 'success'],
            ['expired', 'hourglass-bottom', 'danger'],
            ['suspended', 'pause-circle', 'warning'],
            ['pending', 'clock', 'info'],
        ] as [$status, $icon, $tone])
            <div class="col-6 col-xl-3">
                <x-stat-card :label="__(Subscriber::STATUSES[$status])" :value="Format::number($counts[$status] ?? 0)" :icon="$icon" :tone="$tone"
                    :href="route('subscribers.index', ['filters' => ['status' => $status]])" />
            </div>
        @endforeach
    </div>

    <x-data-table :table="$table" :url="route('subscribers.index')" />
@endsection
