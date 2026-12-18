@props(['id', 'title', 'placement' => 'end'])
<div class="offcanvas offcanvas-{{ $placement }}" tabindex="-1" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title fs-5" id="{{ $id }}-title">{{ $title }}</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('Close') }}"></button>
    </div>
    <div class="offcanvas-body">{{ $slot }}</div>
    @isset($footer)
        <div class="border-top p-3 d-flex gap-2 justify-content-end">{{ $footer }}</div>
    @endisset
</div>
