@extends('layouts.app')
@section('title', __('Audit Log'))

@section('content')
    <x-page-header :title="bi('Audit Log')" :description="__('Who changed what, and when.')" :breadcrumbs="[__('Audit Log') => null]" />
    <x-data-table :table="$table" :url="route('audit.index')" />
@endsection
