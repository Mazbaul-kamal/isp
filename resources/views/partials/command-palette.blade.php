<div class="modal fade command-palette" id="command-palette" tabindex="-1" aria-label="{{ __('Search') }}" aria-hidden="true" data-url="{{ route('search') }}">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="position-relative">
                <i class="bi bi-search command-search-icon"></i>
                <input type="text" class="form-control command-input" placeholder="{{ __('Type a page name or search…') }}" aria-label="{{ __('Search') }}" autocomplete="off">
            </div>
            <div class="command-results" role="listbox"></div>
            <div class="command-footer">
                <span><kbd>↑</kbd> <kbd>↓</kbd> {{ __('to move') }}</span>
                <span><kbd>Enter</kbd> {{ __('to open') }}</span>
                <span><kbd>Esc</kbd> {{ __('to close') }}</span>
            </div>
        </div>
    </div>
</div>
