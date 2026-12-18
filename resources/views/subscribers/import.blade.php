@extends('layouts.app')
@php use App\Support\Format; @endphp
@section('title', __('Import subscribers'))

@section('content')
    <x-page-header :title="bi('Import subscribers')" :description="__('Bring your existing customers in from a spreadsheet or straight from a MikroTik router.')" :breadcrumbs="[__('Subscribers') => route('subscribers.index'), __('Import') => null]" />

    <ul class="nav nav-pills mb-4" role="tablist">
        <li class="nav-item" role="presentation"><button class="nav-link {{ $tab === 'router' ? '' : 'active' }}" data-bs-toggle="pill" data-bs-target="#import-excel" type="button" role="tab"><i class="bi bi-file-earmark-spreadsheet"></i> {{ __('From Excel') }}</button></li>
        <li class="nav-item" role="presentation"><button class="nav-link {{ $tab === 'router' ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#import-router" type="button" role="tab"><i class="bi bi-router"></i> {{ __('From MikroTik') }}</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade {{ $tab === 'router' ? '' : 'show active' }}" id="import-excel" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-7">
                    <x-card :title="__('Upload file')">
                        <form method="POST" action="{{ route('subscriber-imports.store') }}" enctype="multipart/form-data" novalidate>
                            @csrf
                            <x-form.input name="file" type="file" :label="__('Excel or CSV file')" accept=".xlsx,.xls,.csv" required :help="__('Up to :count rows and 10 MB.', ['count' => Format::number(App\Modules\Subscribers\Services\SubscriberImportService::MAX_ROWS)])" />
                            <x-form.switch name="push" :label="__('Create the accounts on the routers too')" :help="__('Leave off if these accounts already exist on the router.')" />
                            <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i> {{ __('Import') }}</button>
                        </form>
                    </x-card>

                    @if ($result && $result['errors'])
                        <x-card :title="__('Rows not imported')" :subtitle="__('Fix these rows and import the file again. Rows already imported are skipped as duplicates.')" class="mt-4" flush>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th scope="col">{{ __('Row') }}</th><th scope="col">{{ __('Problem') }}</th></tr></thead>
                                    <tbody>
                                        @foreach ($result['errors'] as $line => $messages)
                                            <tr><td>{{ Format::number($line) }}</td><td class="small text-danger">{{ implode(' ', $messages) }}</td></tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-card>
                    @endif
                </div>
                <div class="col-lg-5">
                    <x-card :title="__('How to prepare the file')">
                        <ol class="small ps-3 mb-3">
                            <li>{{ __('Download the template and keep the first row (column names) as it is.') }}</li>
                            <li>{{ __('Zone: use the zone code or name. Package: the package name. Router: the router name.') }}</li>
                            <li>{{ __('Status can be active, pending, suspended or expired. Dates as YYYY-MM-DD.') }}</li>
                            <li>{{ __('Mobile numbers and digits may be in Bangla or English.') }}</li>
                        </ol>
                        <a href="{{ route('subscriber-imports.template') }}" class="btn btn-white"><i class="bi bi-download"></i> {{ __('Download template') }}</a>
                    </x-card>
                </div>
            </div>
        </div>

        <div class="tab-pane fade {{ $tab === 'router' ? 'show active' : '' }}" id="import-router" role="tabpanel">
            <x-card class="mb-4">
                <form method="GET" action="{{ route('subscriber-imports.create') }}" class="row g-2 align-items-end" data-no-loading>
                    <x-form.select name="router_id" :label="__('Router')" :options="$routers" :value="$router?->id" :placeholder="__('Select router')" required class="col-md-5 mb-0" />
                    <x-form.select name="service" :label="__('Account type')" :options="['pppoe' => __('PPPoE'), 'hotspot' => __('Hotspot')]" :value="$service" :tom="false" class="col-md-4 mb-0" />
                    <div class="col-md-3"><button type="submit" class="btn btn-white w-100"><i class="bi bi-search"></i> {{ __('Read accounts') }}</button></div>
                </form>
            </x-card>

            @if ($error)
                <div class="alert alert-danger" role="alert">{{ __('Could not read the router: :error', ['error' => $error]) }}</div>
            @elseif ($preview !== null)
                @php $new = collect($preview)->reject(fn ($r) => $r['exists']); @endphp
                <form method="POST" action="{{ route('subscriber-imports.router') }}" novalidate>
                    @csrf
                    <input type="hidden" name="router_id" value="{{ $router->id }}">
                    <input type="hidden" name="service" value="{{ $service }}">

                    <x-card :title="__(':count accounts found, :new not in Mkodex yet', ['count' => Format::number(count($preview)), 'new' => Format::number($new->count())])" flush>
                        @if (count($preview) === 0)
                            <x-empty-state icon="inbox" :title="__('No accounts found on this router')" :text="__('Check the account type, or add the accounts on the router first.')" />
                        @elseif ($new->isEmpty())
                            <x-empty-state icon="check2-all" :title="__('Everything is already imported')" />
                        @else
                            <div class="card-body border-bottom">
                                <div class="row g-2">
                                    <x-form.select name="zone_id" :label="__('Put them in zone')" :options="$zones" :value="session('zone_id')" :placeholder="__('Select zone')" required class="col-md-6 mb-0" />
                                    <x-form.select name="package_id" :label="__('Package when the profile matches none')" :options="$packages" :placeholder="__('Skip those accounts')" class="col-md-6 mb-0" />
                                </div>
                            </div>
                            <div class="table-responsive table-scroll">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead class="sticky-top">
                                        <tr>
                                            <th scope="col"><input type="checkbox" class="form-check-input" data-check-all="router-accounts" checked aria-label="{{ __('Select all') }}"></th>
                                            <th scope="col">{{ __('Username') }}</th>
                                            <th scope="col">{{ __('Profile') }}</th>
                                            <th scope="col">{{ __('Comment') }}</th>
                                            <th scope="col">{{ __('Status') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($new as $row)
                                            <tr>
                                                <td><input type="checkbox" class="form-check-input" name="usernames[]" value="{{ $row['account']->username }}" data-check-group="router-accounts" checked aria-label="{{ $row['account']->username }}"></td>
                                                <td><code>{{ $row['account']->username }}</code></td>
                                                <td>{{ $row['account']->profile ?: '—' }} @unless ($row['package_id'])<span class="badge text-bg-warning">{{ __('No package') }}</span>@endunless</td>
                                                <td class="small">{{ $row['account']->comment ?: '—' }}</td>
                                                <td>{!! App\Support\Html::badge($row['account']->disabled ? 'suspended' : 'active') !!}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <x-slot:footer>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="small text-body-secondary">{{ __('Accounts are not changed on the router. Add phone numbers and documents afterwards.') }}</span>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-download"></i> {{ __('Import selected') }}</button>
                                </div>
                            </x-slot:footer>
                        @endif
                    </x-card>
                </form>
            @endif
        </div>
    </div>
@endsection
