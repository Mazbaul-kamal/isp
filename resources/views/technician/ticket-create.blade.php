@extends('layouts.field', ['fieldApp' => 'technician'])
@section('title', __('New ticket'))
@section('back', route('technician.tickets'))

@section('content')
    <form method="POST" action="{{ route('technician.tickets.store') }}" class="card" novalidate>
        @csrf
        <div class="card-body">
            <p class="small text-body-secondary">{{ __('For a problem you found on site. The ticket is assigned to you.') }}</p>
            <x-form.select name="subscriber_id" :label="__('Subscriber')" :placeholder="__('Type to search…')" :data-remote="route('subscribers.lookup')" required />
            <x-form.select name="category_id" :label="__('Category')" :options="$categories" :placeholder="__('Select')" :tom="false" required />
            <x-form.input name="subject" :label="__('Subject')" required />
            <x-form.textarea name="description" :label="__('Details')" rows="3" />
            <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-check-lg"></i> {{ __('Open ticket') }}</button>
        </div>
    </form>
@endsection
