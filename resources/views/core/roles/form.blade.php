@extends('layouts.app')
@php
    $editing = $role->exists;
    $system = $editing && \App\Modules\Core\Services\RoleService::isSystem($role);
@endphp
@section('title', $editing ? __('Edit role') : __('New role'))

@section('content')
    <x-page-header :title="$editing ? __($role->name) : bi('New role')"
        :description="__('Tick the permissions this role should have.')"
        :breadcrumbs="[__('Roles & Permissions') => route('roles.index'), ($editing ? __('Edit') : __('New')) => null]" />

    <form method="POST" action="{{ $editing ? route('roles.update', $role) : route('roles.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-card class="mb-4">
            <div class="row">
                <x-form.input name="name" :label="__('Role name')" :value="$role->name" required :readonly="$system" class="col-md-6 mb-0"
                    :help="$system ? __('Built-in role: the name cannot be changed.') : null" />
            </div>
        </x-card>

        <div class="row g-3">
            @foreach ($groups as $key => $group)
                <div class="col-md-6 col-xl-4">
                    <div class="permission-group h-100">
                        <div class="permission-group-header">
                            <strong>{{ __($group['name']) }}</strong>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="all-{{ $key }}" data-check-all="{{ $key }}">
                                <label class="form-check-label small" for="all-{{ $key }}">{{ __('All') }}</label>
                            </div>
                        </div>
                        @foreach ($group['permissions'] as $permission => $label)
                            <div class="permission-item form-check d-flex gap-2 ps-3 pe-3 m-0">
                                <input class="form-check-input ms-0 mt-1 flex-shrink-0" type="checkbox" name="permissions[]" value="{{ $permission }}" id="p-{{ $permission }}" data-check-group="{{ $key }}"
                                    @checked(in_array($permission, old('permissions', $granted), true))>
                                <label class="form-check-label" for="p-{{ $permission }}">
                                    {{ __($label) }}
                                    <code class="d-block">{{ $permission }}</code>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        @error('permissions')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('roles.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Save role') }}</button>
        </div>
    </form>
@endsection
