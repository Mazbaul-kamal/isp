@extends('layouts.app')
@section('title', __('My profile'))

@section('content')
    <x-page-header :title="bi('My profile')" :breadcrumbs="[__('My profile') => null]">
        <x-slot:actions>
            <a href="{{ route('profile.security') }}" class="btn btn-white"><i class="bi bi-shield-lock"></i> {{ __('Password & security') }}</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('user-profile-information.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        <div class="row g-4">
            <div class="col-lg-8">
                <x-card :title="__('Profile information')">
                    <div class="row">
                        <x-form.input name="name" :label="__('Full name')" :value="$user->name" required bag="updateProfileInformation" class="col-md-6 mb-3" />
                        <x-form.input name="phone" :label="__('Mobile number')" :value="$user->phone" placeholder="01XXXXXXXXX" bag="updateProfileInformation" class="col-md-6 mb-3" />
                        <x-form.input name="email" type="email" :label="__('Email')" :value="$user->email" required bag="updateProfileInformation" class="col-md-6 mb-3" />
                        <x-form.select name="locale" :label="__('Language')" :value="$user->locale ?? app()->getLocale()" :options="['bn' => 'বাংলা', 'en' => 'English']" :tom="false" required bag="updateProfileInformation" class="col-md-3 mb-3" />
                        <x-form.select name="theme" :label="__('Theme')" :value="$user->theme" :options="['light' => __('Light'), 'dark' => __('Dark'), 'auto' => __('System')]" :tom="false" required bag="updateProfileInformation" class="col-md-3 mb-3" />
                    </div>
                </x-card>
            </div>
            <div class="col-lg-4">
                <x-card :title="__('Photo')">
                    <div class="text-center mb-3">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="" class="avatar avatar-lg" id="avatar-preview">
                        @else
                            <img src="" alt="" class="avatar avatar-lg d-none" id="avatar-preview">
                            <span class="avatar avatar-lg avatar-initials">{{ $user->initials() }}</span>
                        @endif
                    </div>
                    <x-form.input name="avatar" type="file" accept="image/png,image/jpeg,image/webp" data-preview="#avatar-preview" bag="updateProfileInformation" class="mb-0" :help="__('JPG, PNG or WebP, up to 1 MB.')" />
                </x-card>
            </div>
        </div>
        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('Save changes') }}</button>
        </div>
    </form>
@endsection
