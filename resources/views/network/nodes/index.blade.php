@extends('layouts.app')
@section('title', __('POP, OLT & Boxes'))

@section('content')
    <x-page-header :title="bi('POP, OLT & Boxes')" :description="__('Your network equipment from POP to the box at the customer’s doorstep.')" :breadcrumbs="[__('Network') => null, __('POP, OLT & Boxes') => null]">
        <x-slot:actions>
            @can('zones.manage')
                <div class="dropdown">
                    <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-plus-lg"></i> {{ __('Add equipment') }}</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        @foreach (App\Modules\Network\Models\NetworkNode::TYPES as $type => $label)
                            <li><button type="button" class="dropdown-item" data-remote-offcanvas="{{ route('nodes.create', ['type' => $type]) }}"><i class="bi bi-{{ App\Modules\Network\Models\NetworkNode::ICONS[$type] }}"></i> {{ __($label) }}</button></li>
                        @endforeach
                    </ul>
                </div>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('nodes.index')" />
@endsection
