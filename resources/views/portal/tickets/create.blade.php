@extends('layouts.portal')
@section('title', __('Report a problem'))
@section('back', route('portal.tickets.index'))

@section('content')
    <form method="POST" action="{{ route('portal.tickets.store') }}" class="card" novalidate>
        @csrf
        <div class="card-body">
            <x-form.select name="category_id" :label="__('Problem')" :options="$categories" :placeholder="__('Select')" :tom="false" required />
            <x-form.input name="subject" :label="__('Subject')" required :placeholder="__('e.g. No internet since morning')" />
            <x-form.textarea name="description" :label="__('Details')" rows="4" :help="__('What lights are on the ONU/router? Since when? Anything that helps us fix it faster.')" />
            <button type="submit" class="btn btn-primary btn-lg w-100"><i class="bi bi-send"></i> {{ __('Send') }}</button>
        </div>
    </form>
@endsection
