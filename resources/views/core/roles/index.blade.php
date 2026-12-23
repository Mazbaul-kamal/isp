@extends('layouts.app')
@section('title', __('Roles & Permissions'))

@section('content')
    <x-page-header :title="bi('Roles & Permissions')" :description="__('Each role is a set of permissions. One user can have several roles.')" :breadcrumbs="[__('Roles & Permissions') => null]">
        <x-slot:actions>
            <div class="dropdown">
                <button type="button" class="btn btn-white" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download"></i> {{ __('Export') }}</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('roles.index', ['export' => 'xlsx']) }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                    <li><a class="dropdown-item" href="{{ route('roles.index', ['export' => 'csv']) }}"><i class="bi bi-filetype-csv me-2"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('roles.index', ['export' => 'pdf']) }}"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i>PDF</a></li>
                </ul>
            </div>
            @can('roles.manage')
                <a href="{{ route('roles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('New role') }}</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="row g-3">
        @foreach ($roles as $role)
            @php
                $superAdmin = $role->name === 'Super Admin';
                $system = \App\Modules\Core\Services\RoleService::isSystem($role);
            @endphp
            <div class="col-md-6 col-xl-4">
                <x-card class="role-card h-100">
                    <div class="d-flex gap-3">
                        <span class="role-card-icon" aria-hidden="true"><i class="bi bi-shield-check"></i></span>
                        <div class="min-w-0">
                            <h2 class="role-card-name">{{ __($role->name) }}</h2>
                            <span class="badge text-bg-light border">{{ $system ? __('Built-in') : __('Custom') }}</span>
                        </div>
                    </div>
                    <div class="role-card-counts">
                        <span><i class="bi bi-people" aria-hidden="true"></i> {{ __(':count users', ['count' => num($role->users_count)]) }}</span>
                        <span><i class="bi bi-key" aria-hidden="true"></i> {{ $superAdmin ? __('All (full access)') : __(':count permissions', ['count' => num($role->permissions_count)]) }}</span>
                    </div>
                    @if (! $superAdmin && auth()->user()->can('roles.manage'))
                        <x-slot:footer>
                            <div class="d-flex justify-content-between gap-2">
                                <a href="{{ route('roles.edit', $role) }}" class="btn btn-sm btn-soft-primary"><i class="bi bi-sliders"></i> {{ __('Edit permissions') }}</a>
                                @unless ($system)
                                    <form method="POST" action="{{ route('roles.destroy', $role) }}" data-confirm="{{ __('Delete the role :name?', ['name' => $role->name]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-ghost text-danger"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                                    </form>
                                @endunless
                            </div>
                        </x-slot:footer>
                    @endif
                </x-card>
            </div>
        @endforeach
    </div>
@endsection
