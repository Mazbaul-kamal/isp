@extends('layouts.app')
@section('title', __('Notifications'))

@section('content')
    <x-page-header :title="bi('Notifications')" :breadcrumbs="[__('Notifications') => null]">
        <x-slot:actions>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="btn btn-white"><i class="bi bi-check2-all"></i> {{ __('Mark all read') }}</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-card :flush="true">
        <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                <a href="{{ route('notifications.open', $notification->id) }}" class="list-group-item list-group-item-action py-3 {{ $notification->read_at ? '' : 'fw-medium' }}">
                    <div class="d-flex justify-content-between gap-3">
                        <span>{{ $notification->data['title'] ?? __('Notification') }}</span>
                        <small class="text-body-tertiary text-nowrap">{{ \App\Support\Format::ago($notification->created_at) }}</small>
                    </div>
                    @if (! empty($notification->data['body']))
                        <div class="small text-body-secondary fw-normal">{{ $notification->data['body'] }}</div>
                    @endif
                </a>
            @empty
                <x-empty-state icon="bell-slash" :title="__('No notifications')" :text="__('Alerts about bills, payments and tickets will appear here.')" />
            @endforelse
        </div>
        @if ($notifications->hasPages())
            <x-slot:footer>{{ $notifications->links() }}</x-slot:footer>
        @endif
    </x-card>
@endsection
