@extends('layouts.app')
@section('title', __('Reports'))
@section('content')
    <x-page-header :title="bi('Reports')" :description="__('Review operational records and export your filtered results.')" />
    <div class="row g-3">
        @forelse($reports as $key => [$label, , , , $icon])
            <div class="col-md-6 col-xl-4">
                <a class="card card-body h-100 text-decoration-none text-body flex-row align-items-center gap-3" href="{{ route('reports.show',$key) }}">
                    <span class="stat-icon tone-primary"><i class="bi bi-{{ $icon }}"></i></span>
                    <span class="fw-semibold">{{ __($label) }}</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            </div>
        @empty
            <x-empty-state :title="__('No reports available for this role')" />
        @endforelse
    </div>
@endsection
