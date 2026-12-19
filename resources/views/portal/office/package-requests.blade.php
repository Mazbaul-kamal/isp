@extends('layouts.app')
@section('title', __('Package requests'))

@section('content')
    <x-page-header :title="bi('Package requests')" :description="__('Customers ask for a package change from the self-care portal. Approving changes the package now and puts the price difference on the next bill.')"
        :breadcrumbs="[__('Subscribers') => route('subscribers.index'), __('Package requests') => null]" />

    @if ($pending > 0)
        <div class="alert alert-info"><i class="bi bi-hourglass-split me-1"></i> {{ __('Requests waiting: :count', ['count' => \App\Support\Format::number($pending)]) }}</div>
    @endif

    <x-data-table :table="$table" :url="route('package-requests.index')" />
@endsection
