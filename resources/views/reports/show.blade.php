@extends('layouts.app')
@section('title',$title)
@section('content')
    <x-page-header :title="$title" :breadcrumbs="[__('Reports') => route('reports.index'), $title => null]" />
    <p class="small text-body-secondary">{{ __('PDF includes up to :limit filtered rows. Excel includes all matches.', ['limit' => num(\App\Support\DataTables\DataTable::PDF_ROW_LIMIT)]) }}</p>
    <x-data-table :table="$table" />
@endsection
