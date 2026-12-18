@extends('layouts.app')
@php
    $editing = $package->exists;
    $types = collect(App\Modules\Network\Models\Package::TYPES)->map(fn ($label) => __($label))->all();
@endphp
@section('title', $editing ? __('Edit package') : __('Add package'))

@section('content')
    <x-page-header :title="$editing ? $package->name : bi('Add package')"
        :breadcrumbs="[__('Packages') => route('packages.index'), ($editing ? __('Edit') : __('Add')) => null]" />

    <form method="POST" action="{{ $editing ? route('packages.update', $package) : route('packages.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <x-card>
                    <div class="form-section">
                        <div class="form-section-title">{{ __('Package details') }}</div>
                        <div class="form-section-description">{{ __('Shown on invoices, the customer portal and the collector app.') }}</div>
                        <div class="row">
                            <x-form.input name="name" :label="__('Package name')" :value="$package->name" placeholder="Home 20 Mbps" required class="col-md-6 mb-3" />
                            <x-form.input name="name_bn" :label="__('Name (Bangla)')" :value="$package->name_bn" placeholder="হোম ২০ এমবিপিএস" class="col-md-6 mb-3" />
                            <x-form.select name="connection_type" :label="__('Connection type')" :options="$types" :value="$package->connection_type" :tom="false" required class="col-md-6 mb-3" />
                            <x-form.input name="validity_days" type="number" min="1" max="366" :label="__('Validity (days)')" :value="$package->validity_days" required class="col-md-6 mb-3" />
                            <x-form.textarea name="description" :label="__('Description')" :value="$package->description" rows="2" class="col-12 mb-0" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Speed & price') }}</div>
                        <div class="form-section-description">{{ __('Leave upload blank to use the same speed as download.') }}</div>
                        <div class="row">
                            <x-form.input name="download_mbps" type="number" step="0.1" min="0.1" :label="__('Download speed (Mbps)')" :value="$package->download_mbps" icon="download" required class="col-md-4 mb-3" />
                            <x-form.input name="upload_mbps" type="number" step="0.1" min="0.1" :label="__('Upload speed (Mbps)')" :value="$package->upload_mbps" icon="upload" class="col-md-4 mb-3" />
                            <x-form.input name="price" type="number" step="0.01" min="0" :label="__('Monthly price (৳)')" :value="$package->price" icon="currency-exchange" required class="col-md-4 mb-3" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Router profile') }}</div>
                        <div class="form-section-description">{{ __('The PPPoE or hotspot profile on your MikroTik that sets this speed. Not needed for static IP packages.') }}</div>
                        <div class="row">
                            <x-form.input name="router_profile" :label="__('Profile name')" :value="$package->router_profile" list="router-profiles" autocomplete="off" class="col-md-6 mb-3" />
                            @if ($routers->isNotEmpty())
                                <div class="col-md-6 mb-3">
                                    <label for="profile-source" class="form-label">{{ __('Load profiles from router') }}</label>
                                    <select id="profile-source" class="form-select" data-profile-loader="{{ route('routers.profiles', ['router' => '__ID__']) }}" data-profile-list="#router-profiles">
                                        <option value="">{{ __('Select router') }}</option>
                                        @foreach ($routers as $id => $name)
                                            <option value="{{ $id }}">{{ $name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-text" data-profile-status></div>
                                </div>
                            @endif
                            <datalist id="router-profiles"></datalist>
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="col-lg-4">
                <x-card :title="__('Visibility')">
                    <x-form.switch name="is_active" :label="__('Active')" :checked="(bool) old('is_active', $package->is_active)" :help="__('Inactive packages cannot be given to new subscribers.')" />
                    <x-form.switch name="show_in_portal" :label="__('Show in customer portal')" :checked="(bool) old('show_in_portal', $package->show_in_portal)" :help="__('Subscribers can see and request this package.')" />
                    <x-form.input name="sort_order" type="number" min="0" :label="__('Sort order')" :value="$package->sort_order ?? 0" class="mb-0" />
                </x-card>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('packages.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? __('Save changes') : __('Add package') }}</button>
        </div>
    </form>
@endsection
