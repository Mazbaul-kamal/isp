@extends('layouts.portal', ['guest' => true])
@section('title', __('Choose connection'))

@section('content')
    <h1 class="h5 mt-2">{{ __('This number has more than one connection') }}</h1>
    <p class="text-body-secondary">{{ __('Choose the one you want to open. You can switch later from Account.') }}</p>
    <div class="list-group collector-list">
        @foreach ($accounts as $account)
            <form method="POST" action="{{ route('portal.accounts.choose', $account) }}" class="list-group-item p-0">
                @csrf
                <button type="submit" class="btn w-100 text-start d-flex align-items-center gap-3 p-3">
                    <i class="bi bi-router fs-4 text-primary"></i>
                    <span class="min-w-0 flex-grow-1">
                        <span class="d-block fw-medium">{{ $account->name }}</span>
                        <span class="small text-body-secondary">{{ $account->code }} · {{ $account->package?->localName() }}</span>
                    </span>
                    {!! \App\Support\Html::badge($account->status, __(\App\Modules\Subscribers\Models\Subscriber::STATUSES[$account->status] ?? $account->status)) !!}
                </button>
            </form>
        @endforeach
    </div>
@endsection
