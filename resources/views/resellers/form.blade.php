@extends('layouts.app')
@php
    use App\Modules\Resellers\Models\Reseller;
    $editing = $reseller->exists;
@endphp
@section('title', $editing ? __('Edit reseller') : __('Add reseller'))

@section('content')
    <x-page-header :title="$editing ? $reseller->name : bi('Add reseller')"
        :breadcrumbs="[__('Resellers') => route('resellers.index'), ($editing ? (string) $reseller->code : __('Add')) => $editing ? route('resellers.show', $reseller) : null, ...($editing ? [__('Edit') => null] : [])]" />

    <form method="POST" action="{{ $editing ? route('resellers.update', $reseller) : route('resellers.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-xl-8">
                <x-card>
                    <div class="form-section">
                        <div class="form-section-title">{{ __('Reseller details') }}</div>
                        <div class="form-section-description">{{ __('Shown on the reseller statement and in the reseller panel.') }}</div>
                        <div class="row">
                            <x-form.input name="name" :label="__('Contact name')" :value="$reseller->name" required class="col-md-6 mb-3" />
                            <x-form.input name="company" :label="__('Business name')" :value="$reseller->company" placeholder="Rahim Net" class="col-md-6 mb-3" />
                            <x-form.input name="phone" :label="__('Mobile number')" :value="$reseller->phone" icon="phone" placeholder="01XXXXXXXXX" inputmode="tel" required class="col-md-6 mb-3" />
                            <x-form.input name="email" type="email" :label="__('Email')" :value="$reseller->email" class="col-md-6 mb-3" />
                            <x-form.textarea name="address" :label="__('Address')" :value="$reseller->address" rows="2" class="col-12 mb-0" />
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ __('Pricing & balance') }}</div>
                        <div class="form-section-description">{{ __('The reseller pays the package price less its commission when it renews a customer, unless you set its own wholesale price for that package. When its customer pays your office directly, the reseller earns the commission instead.') }}</div>
                        <div class="row">
                            <x-form.input name="commission_rate" type="number" step="0.01" min="0" max="100" :label="__('Commission rate (%)')" :value="$reseller->commission_rate" icon="percent" required class="col-md-6 mb-3" />
                            <x-form.input name="credit_limit" type="number" step="0.01" min="0" :label="__('Credit limit (৳)')" :value="$reseller->credit_limit" icon="currency-exchange" class="col-md-6 mb-3"
                                :help="__('How far below zero the balance may go. 0 = prepaid only.')" />
                            <div class="col-12">
                                <x-form.switch name="auto_renew" :label="__('Renew automatically')" :checked="(bool) old('auto_renew', $reseller->auto_renew)"
                                    :help="__('Pay each new bill of its customers from the balance as soon as it is made, if the balance is enough.')" class="mb-0" />
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title">{{ $editing ? __('Add a login') : __('Panel login') }}</div>
                        <div class="form-section-description">{{ __('The reseller signs in with this email or mobile to manage its own customers. Leave blank to skip.') }}</div>
                        @if ($editing && $reseller->users->isNotEmpty())
                            <ul class="list-unstyled small mb-3">
                                @foreach ($reseller->users as $login)
                                    <li><i class="bi bi-person-badge me-1"></i>{{ $login->email }}@if ($login->phone) · {{ $login->phone }}@endif</li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="row">
                            <x-form.input name="login_email" type="email" :label="__('Login email')" autocomplete="off" class="col-md-6 mb-3" />
                            <x-form.input name="login_phone" :label="__('Login mobile')" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="off" class="col-md-6 mb-3" />
                            <x-form.input name="login_password" type="password" :label="__('Password')" autocomplete="new-password" class="col-md-6 mb-3" />
                            <x-form.input name="login_password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" class="col-md-6 mb-3" />
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="col-xl-4">
                <x-card :title="__('Status')">
                    <x-form.select name="status" :label="__('Status')" :options="collect(Reseller::STATUSES)->map(fn ($s) => __($s))->all()" :value="$reseller->status" :tom="false" required
                        :help="__('A suspended reseller cannot sign in or renew customers.')" />
                    <x-form.textarea name="notes" :label="__('Notes')" :value="$reseller->notes" rows="3" class="mb-0" />
                </x-card>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="{{ $editing ? route('resellers.show', $reseller) : route('resellers.index') }}" class="btn btn-white">{{ __('Cancel') }}</a>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $editing ? __('Save changes') : __('Add reseller') }}</button>
        </div>
    </form>
@endsection
