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

        <x-card :title="__('Permissions')">
            <x-slot:actions>
                <button type="button" class="btn btn-sm btn-ghost" data-check-set="permissions" data-check-value="1">{{ __('Select all') }}</button>
                <button type="button" class="btn btn-sm btn-ghost" data-check-set="permissions" data-check-value="0">{{ __('Clear all') }}</button>
            </x-slot:actions>

            <div data-check-scope="permissions">
                @foreach ($groups as $key => $group)
                    <fieldset class="permission-row" data-check-scope="{{ $key }}">
                        <legend class="visually-hidden">{{ __($group['name']) }}</legend>
                        <div class="permission-row-name">
                            <strong aria-hidden="true">{{ __($group['name']) }}</strong>
                            <div class="small">
                                <button type="button" class="permission-row-link" data-check-set="{{ $key }}" data-check-value="1">{{ __('All') }}</button>
                                <span aria-hidden="true">·</span>
                                <button type="button" class="permission-row-link" data-check-set="{{ $key }}" data-check-value="0">{{ __('None') }}</button>
                            </div>
                        </div>
                        <div class="permission-row-chips">
                            @foreach ($group['permissions'] as $permission => $label)
                                <label class="permission-chip" title="{{ $permission }}">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, old('permissions', $granted), true))>
                                    <span>{{ __($label) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </x-card>

        @error('permissions')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('roles.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Save role') }}</button>
        </div>
    </form>
@endsection
