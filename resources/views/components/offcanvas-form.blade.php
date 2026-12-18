@props(['title', 'action', 'method' => 'POST', 'submit' => null])
{{-- Body of the shared #remote-offcanvas drawer: a data-ajax form with header, scrolling body and footer. --}}
<div class="offcanvas-header border-bottom">
    <h2 class="offcanvas-title fs-5">{{ $title }}</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
</div>
<form method="POST" action="{{ $action }}" class="offcanvas-form" data-ajax novalidate {{ $attributes }}>
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif
    <div class="offcanvas-body">{{ $slot }}</div>
    <div class="border-top p-3 d-flex gap-2 justify-content-end">
        <button type="button" class="btn btn-white" data-bs-dismiss="offcanvas">{{ __('Cancel') }}</button>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ $submit ?? __('Save') }}</button>
    </div>
</form>
