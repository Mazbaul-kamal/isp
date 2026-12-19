@extends('layouts.app')
@php $editing = $user->exists; @endphp
@section('title', $editing ? __('Edit user') : __('Add user'))

@section('content')
    <x-page-header :title="$editing ? $user->name : bi('Add user')"
        :breadcrumbs="[__('Staff Users') => route('users.index'), ($editing ? __('Edit') : __('Add')) => null]" />

    <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <x-card>
                    <div class="form-section">
                        <div class="form-section-title">{{ __('Basic information') }}</div>
                        <div class="form-section-description">{{ __('Name and contact details used across the system.') }}</div>
                        <div class="row">
                            <x-form.input name="name" :label="__('Full name')" :value="$user->name" required class="col-md-6 mb-3" />
                            <x-form.input name="phone" :label="__('Mobile number')" :value="$user->phone" icon="phone" placeholder="01XXXXXXXXX" inputmode="tel" class="col-md-6 mb-3" />
                            <x-form.input name="email" type="email" :label="__('Email')" :value="$user->email" icon="envelope" required class="col-md-6 mb-3" />
                            <x-form.select name="locale" :label="__('Language')" :value="$user->locale" :placeholder="__('Company default')" :options="['bn' => 'বাংলা', 'en' => 'English']" :tom="false" class="col-md-6 mb-3" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Password') }}</div>
                        <div class="form-section-description">{{ $editing ? __('Leave blank to keep the current password.') : __('At least 8 characters with letters and numbers.') }}</div>
                        <div class="row">
                            <x-form.input name="password" type="password" :label="__('Password')" :required="! $editing" autocomplete="new-password" class="col-md-6 mb-3" />
                            <x-form.input name="password_confirmation" type="password" :label="__('Confirm password')" :required="! $editing" autocomplete="new-password" class="col-md-6 mb-3" />
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="col-lg-4">
                <x-card :title="__('Access')" class="mb-4">
                    @php $self = $editing && auth()->user()->is($user); @endphp
                    <x-form.select name="roles[]" :label="__('Role')" :options="$roles->mapWithKeys(fn ($r) => [$r => __($r)])->all()" :value="$user->roles->pluck('name')->all()" multiple required :disabled="$self" />
                    <x-form.select name="status" :label="__('Status')" :options="['active' => __('Active'), 'inactive' => __('Inactive')]" :value="$user->status" :tom="false" required :disabled="$self" />
                    <x-form.select name="zones[]" :label="__('Work areas')" :options="$zones" :value="$user->exists ? $user->zones->pluck('id')->all() : []" multiple
                        :help="__('For collectors and technicians: they see subscribers of these areas only. Leave empty for all areas.')" />
                    @if ($self)
                        <input type="hidden" name="status" value="{{ $user->status }}">
                        @foreach ($user->roles as $role)
                            <input type="hidden" name="roles[]" value="{{ $role->name }}">
                        @endforeach
                        <div class="form-text mt-n2">{{ __('You cannot change your own role or status.') }}</div>
                    @endif
                </x-card>

                <x-card :title="__('Photo')">
                    <div class="d-flex align-items-center gap-3">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="" class="avatar avatar-lg" id="avatar-preview">
                        @else
                            <img src="" alt="" class="avatar avatar-lg d-none" id="avatar-preview">
                        @endif
                        <x-form.input name="avatar" type="file" accept="image/png,image/jpeg,image/webp" data-preview="#avatar-preview" class="mb-0 flex-grow-1" :help="__('JPG, PNG or WebP, up to 1 MB.')" />
                    </div>
                </x-card>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('users.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? __('Save changes') : __('Add user') }}</button>
        </div>
    </form>
@endsection
