@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->latest()->limit(6)->get();
    $unreadCount = $user->unreadNotifications()->count();
@endphp
<header class="app-topbar">
    <button type="button" class="btn btn-icon btn-ghost" data-sidebar-toggle aria-label="{{ __('Toggle menu') }}">
        <i class="bi bi-list"></i>
    </button>

    <button type="button" class="topbar-search d-none d-md-flex" data-command-palette>
        <i class="bi bi-search"></i>
        <span>{{ __('Search or jump to…') }}</span>
        <kbd>Ctrl K</kbd>
    </button>
    <button type="button" class="btn btn-icon btn-ghost d-md-none" data-command-palette aria-label="{{ __('Search') }}">
        <i class="bi bi-search"></i>
    </button>

    <div class="topbar-actions">
        {{-- Zone switcher: limits subscriber and connection lists to one zone and its sub-zones --}}
        @can('subscribers.view')
            @php
                $zoneOptions = App\Modules\Network\Models\Zone::treeOptions();
                $currentZone = session('zone_id');
            @endphp
            @if ($zoneOptions)
                <div class="dropdown">
                    <button class="btn btn-sm btn-ghost zone-switcher" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Working zone') }}">
                        <i class="bi bi-geo-alt"></i>
                        <span class="d-none d-lg-inline">{{ $currentZone && isset($zoneOptions[$currentZone]) ? trim($zoneOptions[$currentZone], " \u{2014}") : __('All zones') }}</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end zone-menu">
                        <form method="POST" action="{{ route('zones.switch') }}" data-no-loading>
                            @csrf
                            <button type="submit" name="zone_id" value="" class="dropdown-item {{ $currentZone ? '' : 'active' }}"><i class="bi bi-globe2 me-2"></i>{{ __('All zones') }}</button>
                            <div class="dropdown-divider"></div>
                            @foreach ($zoneOptions as $zoneId => $zoneLabel)
                                <button type="submit" name="zone_id" value="{{ $zoneId }}" class="dropdown-item {{ (int) $currentZone === (int) $zoneId ? 'active' : '' }}">{{ $zoneLabel }}</button>
                            @endforeach
                        </form>
                    </div>
                </div>
            @endif
        @endcan

        {{-- Language --}}
        <form method="POST" action="{{ route('locale.update', app()->getLocale() === 'bn' ? 'en' : 'bn') }}" data-no-loading>
            @csrf
            <button type="submit" class="btn btn-sm btn-ghost fw-semibold" title="{{ __('Change language') }}">
                <i class="bi bi-translate"></i> {{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}
            </button>
        </form>

        {{-- Theme --}}
        <div class="dropdown">
            <button class="btn btn-icon btn-ghost" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Theme') }}">
                <i class="bi bi-sun" data-theme-icon></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><button type="button" class="dropdown-item" data-theme-value="light"><i class="bi bi-sun me-2"></i>{{ __('Light') }}</button></li>
                <li><button type="button" class="dropdown-item" data-theme-value="dark"><i class="bi bi-moon-stars me-2"></i>{{ __('Dark') }}</button></li>
                <li><button type="button" class="dropdown-item" data-theme-value="auto"><i class="bi bi-circle-half me-2"></i>{{ __('System') }}</button></li>
            </ul>
        </div>

        {{-- Notifications --}}
        <div class="dropdown">
            <button class="btn btn-icon btn-ghost" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Notifications') }}">
                <i class="bi bi-bell"></i>
                @if ($unreadCount)
                    <span class="notification-dot"><span class="visually-hidden">{{ __(':count unread', ['count' => $unreadCount]) }}</span></span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end notification-menu">
                <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
                    <strong>{{ __('Notifications') }}</strong>
                    @if ($unreadCount)
                        <form method="POST" action="{{ route('notifications.read-all') }}" data-no-loading>
                            @csrf
                            <button class="btn btn-link btn-sm p-0">{{ __('Mark all read') }}</button>
                        </form>
                    @endif
                </div>
                @forelse ($unread as $notification)
                    <a href="{{ route('notifications.open', $notification->id) }}" class="notification-item unread">
                        <div class="fw-medium small">{{ $notification->data['title'] ?? __('Notification') }}</div>
                        @if (! empty($notification->data['body']))
                            <div class="small text-body-secondary">{{ $notification->data['body'] }}</div>
                        @endif
                        <div class="small text-body-tertiary mt-1">{{ \App\Support\Format::ago($notification->created_at) }}</div>
                    </a>
                @empty
                    <x-empty-state icon="bell-slash" :title="__('You are all caught up')" class="py-4" />
                @endforelse
                <a href="{{ route('notifications.index') }}" class="d-block text-center small py-2">{{ __('View all') }}</a>
            </div>
        </div>

        {{-- User --}}
        <div class="dropdown ms-1">
            <button class="btn btn-ghost d-flex align-items-center gap-2 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                {!! \App\Support\Html::avatar($user->avatarUrl(), $user->initials()) !!}
                <span class="d-none d-lg-block text-start lh-sm">
                    <span class="d-block fw-medium small text-body-emphasis">{{ $user->name }}</span>
                    <span class="d-block text-body-tertiary text-2xs">{{ __($user->getRoleNames()->first() ?? '') }}</span>
                </span>
                <i class="bi bi-chevron-down small d-none d-lg-inline"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="px-3 py-2 small text-body-secondary">{{ $user->email }}</li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>{{ __('My profile') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('profile.security') }}"><i class="bi bi-shield-lock me-2"></i>{{ __('Password & security') }}</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Sign out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
