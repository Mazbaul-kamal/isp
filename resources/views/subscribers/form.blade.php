@extends('layouts.app')
@php
    use App\Modules\Subscribers\Models\Subscriber;
    $editing = $subscriber->exists;
    // The reseller panel reuses this form with its own routes and without office-only fields.
    $panel = $panel ?? false;
    $indexUrl = $panel ? route('reseller.subscribers.index') : route('subscribers.index');
    $showUrl = $editing ? ($panel ? route('reseller.subscribers.show', $subscriber) : route('subscribers.show', $subscriber)) : null;
    $action = $editing
        ? ($panel ? route('reseller.subscribers.update', $subscriber) : route('subscribers.update', $subscriber))
        : ($panel ? route('reseller.subscribers.store') : route('subscribers.store'));
    $resellers = $resellers ?? [];
    $packageOptions = $packages->mapWithKeys(fn ($p) => [$p->id => $p->localName().' · '.$p->speedLabel().' · '.\App\Support\Format::money($p->price)])->all();
    if ($editing && $subscriber->package && ! isset($packageOptions[$subscriber->package_id])) {
        $packageOptions[$subscriber->package_id] = $subscriber->package->localName().' ('.__('Inactive').')';
    }
@endphp
@section('title', $editing ? __('Edit subscriber') : __('Add subscriber'))

@section('content')
    <x-page-header :title="$editing ? $subscriber->name : bi('Add subscriber')"
        :description="$connection ? __('From connection request :number', ['number' => $connection->number]) : null"
        :breadcrumbs="[__('Subscribers') => $indexUrl, ($editing ? $subscriber->code : __('Add')) => $showUrl, ...($editing ? [__('Edit') => null] : [])]" />

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        @if ($connection)
            <input type="hidden" name="connection_request_id" value="{{ $connection->id }}">
        @endif

        <div class="row g-4">
            <div class="col-xl-8">
                <x-card>
                    <div class="form-section">
                        <div class="form-section-title">{{ __('Personal information') }}</div>
                        <div class="form-section-description">{{ __('As written on the NID. Used on bills and receipts.') }}</div>
                        <div class="row">
                            <x-form.input name="name" :label="__('Full name')" :value="$subscriber->name" required class="col-md-6 mb-3" />
                            <x-form.input name="name_bn" :label="__('Name (Bangla)')" :value="$subscriber->name_bn" class="col-md-6 mb-3" />
                            <x-form.input name="phone" :label="__('Mobile number')" :value="$subscriber->phone" icon="phone" placeholder="01XXXXXXXXX" inputmode="tel" required class="col-md-6 mb-3" />
                            <x-form.input name="alt_phone" :label="__('Alternative mobile')" :value="$subscriber->alt_phone" icon="phone" placeholder="01XXXXXXXXX" inputmode="tel" class="col-md-6 mb-3" />
                            <x-form.input name="nid" :label="__('NID number')" :value="$subscriber->nid" inputmode="numeric" class="col-md-6 mb-3" />
                            <x-form.input name="guardian_name" :label="__('Father / husband name')" :value="$subscriber->guardian_name" class="col-md-6 mb-3" />
                            <x-form.input name="dob" :label="__('Date of birth')" :value="$subscriber->dob?->toDateString()" data-datepicker class="col-md-4 mb-3" />
                            <x-form.select name="gender" :label="__('Gender')" :options="collect(Subscriber::GENDERS)->map(fn ($g) => __($g))->all()" :value="$subscriber->gender" :placeholder="__('Select')" :tom="false" class="col-md-4 mb-3" />
                            <x-form.input name="email" type="email" :label="__('Email')" :value="$subscriber->email" class="col-md-4 mb-3" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Connection address') }}</div>
                        <div class="form-section-description">{{ __('Where the line is installed. Zone decides the collector and reports.') }}</div>
                        <div class="row">
                            <x-form.textarea name="address" :label="__('Address')" :value="$subscriber->address" rows="2" required class="col-12 mb-3" />
                            <x-form.select name="zone_id" :label="__('Zone')" :options="$zones" :value="$subscriber->zone_id" :placeholder="__('Select zone')" required class="col-md-6 mb-3" />
                            <x-form.select name="upazila_id" :label="__('Upazila')" :options="$upazilas" :value="$subscriber->upazila_id" :placeholder="__('Select upazila')" class="col-md-6 mb-3" />
                            <x-form.select name="network_node_id" :label="__('Box / ODB')" :options="$nodes" :value="$subscriber->network_node_id" :placeholder="__('Select')" class="col-md-6 mb-3" />
                            <x-form.input name="port" :label="__('Port')" :value="$subscriber->port" class="col-md-2 mb-3" />
                            <x-form.input name="onu_mac" :label="__('ONU MAC')" :value="$subscriber->onu_mac" placeholder="AA:BB:CC:DD:EE:FF" class="col-md-4 mb-3" />
                            <x-form.input name="onu_serial" :label="__('ONU serial')" :value="$subscriber->onu_serial" class="col-md-6 mb-3" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Internet account') }}</div>
                        <div class="form-section-description">{{ __('The PPPoE account is created on the router when the connection is activated.') }}</div>
                        <div class="row">
                            <x-form.select name="package_id" :label="__('Package')" :options="$packageOptions" :value="$subscriber->package_id" :placeholder="__('Select package')" :disabled="$editing" required class="col-md-6 mb-3"
                                :help="$editing ? __('Use “Change package” on the profile to change it with pro-rata.') : null" />
                            @if ($editing)
                                <input type="hidden" name="package_id" value="{{ $subscriber->package_id }}">
                            @endif
                            <x-form.select name="router_id" :label="__('Router')" :options="$routers" :value="$subscriber->router_id" :placeholder="__('Select router')" class="col-md-6 mb-3" />
                            <x-form.input name="pppoe_username" :label="__('PPPoE username')" :value="$subscriber->pppoe_username" autocomplete="off" class="col-md-4 mb-3" />
                            <x-form.input name="pppoe_password" :label="__('PPPoE password')" :value="$editing ? null : $subscriber->pppoe_password" autocomplete="off"
                                :help="$editing ? __('Leave blank to keep the current password.') : __('Leave blank for a random 6-digit password.')" class="col-md-4 mb-3" />
                            <x-form.input name="static_ip" :label="__('Static IP')" :value="$subscriber->static_ip" placeholder="103.110.0.10" :help="__('Only for static IP packages.')" class="col-md-4 mb-3" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Billing') }}</div>
                        <div class="form-section-description">{{ __('Monthly bills are made on the billing day.') }}</div>
                        <div class="row">
                            <x-form.input name="connection_date" :label="__('Connection date')" :value="$subscriber->connection_date?->toDateString()" data-datepicker class="col-md-4 mb-3" />
                            <x-form.input name="billing_day" type="number" min="1" max="28" :label="__('Billing day')" :value="$subscriber->billing_day" :help="__('Day of month, 1–28. Blank = connection day.')" class="col-md-4 mb-3" />
                            @unless ($panel)
                                <x-form.input name="monthly_discount" type="number" step="0.01" min="0" :label="__('Monthly discount (৳)')" :value="$subscriber->monthly_discount" class="col-md-4 mb-3" />
                                @if ($resellers !== [])
                                    <x-form.select name="reseller_id" :label="__('Reseller')" :options="$resellers" :value="$subscriber->reseller_id" :placeholder="__('Own subscriber (no reseller)')" class="col-md-6 mb-3"
                                        :help="__('A reseller\'s subscribers show in its panel and are renewed from its balance.')" />
                                @endif
                            @endunless
                            <x-form.textarea name="notes" :label="__('Notes')" :value="$subscriber->notes" rows="2" class="col-12 mb-0" />
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="col-xl-4">
                @unless ($editing)
                    <x-card :title="__('Activation')" class="mb-4">
                        <x-form.switch name="activate" :label="__('Activate now')" :checked="(bool) old('activate', $connection !== null)"
                            :help="__('Creates the PPPoE account on the router and starts the first period. Leave off to keep the subscriber pending.')" class="mb-0" />
                    </x-card>
                @endunless

                <x-card :title="__('KYC documents')" :subtitle="__('Photo and NID are required by BTRC.')">
                    <div class="mb-3">
                        <label class="form-label" for="f-photo">{{ __('Photo') }}</label>
                        <input type="file" name="photo" id="f-photo" accept="image/jpeg,image/png,image/webp" data-filepond data-max-size="2MB">
                        @error('photo') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="f-nid-files">{{ __('NID copy (front and back)') }}</label>
                        <input type="file" name="nid_files[]" id="f-nid-files" multiple data-max-files="2" accept="image/jpeg,image/png,image/webp,application/pdf" data-filepond data-max-size="4MB">
                        @error('nid_files.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="form-label" for="f-documents">{{ __('Other documents') }}</label>
                        <input type="file" name="documents[]" id="f-documents" multiple data-max-files="5" accept="image/jpeg,image/png,image/webp,application/pdf" data-filepond data-max-size="5MB">
                        @error('documents.*') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                    @if ($editing && $subscriber->media->isNotEmpty())
                        <div class="form-text mt-2">{{ __('Saved files are listed on the profile under Documents.') }}</div>
                    @endif
                </x-card>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ $showUrl ?? $indexUrl }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? __('Save changes') : __('Add subscriber') }}</button>
        </div>
    </form>
@endsection
