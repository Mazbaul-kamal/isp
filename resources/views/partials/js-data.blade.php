{{-- Strings and flash messages for JavaScript. --}}
@php
    $jsStrings = collect([
        'Are you sure?', 'Yes, continue', 'Cancel', 'Loading…', 'No results found', 'Pages', 'per page',
        'Showing _START_ to _END_ of _TOTAL_', 'filtered from _MAX_', 'No entries', 'Nothing found',
        'Try a different search or clear the filters.', 'No records yet', 'Select row', 'Could not load data. Please refresh.',
        'Could not load. Please try again.', 'Show password', 'Hide password', 'Something went wrong', 'Saved', ':count profiles loaded. Start typing in Profile name to pick one.', 'Drop files here or', 'browse', 'This file type is not allowed', 'JPG, PNG, WebP or PDF', 'File is too large', 'Maximum size', 'Tap to undo', 'Remove',
        'Could not save. Check your connection and try again.',
    ])->mapWithKeys(fn ($s) => [$s => __($s)]);

    $statusMessages = [
        'profile-information-updated' => __('Profile updated.'),
        'password-updated' => __('Password changed.'),
        'two-factor-authentication-enabled' => __('Scan the QR code and enter a code from your app to finish turning on 2FA.'),
        'two-factor-authentication-confirmed' => __('Two-factor authentication is on.'),
        'two-factor-authentication-disabled' => __('Two-factor authentication is off.'),
        'recovery-codes-generated' => __('New recovery codes generated. Save them somewhere safe.'),
    ];
    $status = session('status');

    $flash = array_filter([
        'success' => session('success') ?? ($status && isset($statusMessages[$status]) ? $statusMessages[$status] : ($status && ! isset($statusMessages[$status]) ? $status : null)),
        'error' => session('error'),
        'warning' => session('warning'),
        'info' => session('info'),
    ]);
@endphp
<script id="mk-i18n" type="application/json">@json($jsStrings)</script>
@if ($flash)
    <script id="mk-flash" type="application/json">@json($flash)</script>
@endif
