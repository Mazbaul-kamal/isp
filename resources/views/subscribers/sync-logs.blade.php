@extends('layouts.app')
@section('title', __('Router Sync Log'))

@section('content')
    <x-page-header :title="bi('Router Sync Log')" :description="__('Every change sent to your routers. Failed changes are retried automatically.')" :breadcrumbs="[__('Router Sync Log') => null]">
        <x-slot:actions>
            @if ($failed)
                <form method="POST" action="{{ route('sync-logs.retry-failed') }}" data-confirm="{{ __('Send all failed changes again?') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-clockwise"></i> {{ __('Retry :count failed', ['count' => \App\Support\Format::number($failed)]) }}</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-data-table :table="$table" :url="route('sync-logs.index')" />
@endsection
