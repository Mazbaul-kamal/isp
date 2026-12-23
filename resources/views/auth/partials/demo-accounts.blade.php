@php
    $demoCards = \App\Support\DemoAccess::cards();
    $moreCards = array_slice($demoCards, 2);
@endphp

@if ($demoCards !== [])
    <section class="demo-accounts" aria-labelledby="demo-accounts-title">
        <h2 class="demo-accounts-title" id="demo-accounts-title"><i class="bi bi-lightning-charge-fill" aria-hidden="true"></i> {{ __('Demo accounts: sign in with one click') }}</h2>
        <div class="demo-accounts-grid">
            @each('auth.partials.demo-card', array_slice($demoCards, 0, 2), 'card')
        </div>
        @if ($moreCards !== [])
            <details class="demo-accounts-more">
                <summary>
                    <span class="when-closed">{{ __('Show :count more accounts', ['count' => \App\Support\Format::digits((string) count($moreCards))]) }}</span>
                    <span class="when-open">{{ __('Show fewer accounts') }}</span>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </summary>
                <div class="demo-accounts-grid">
                    @each('auth.partials.demo-card', $moreCards, 'card')
                </div>
            </details>
        @endif
        <div class="demo-accounts-divider"><span>{{ __('or') }}</span></div>
    </section>
@endif
