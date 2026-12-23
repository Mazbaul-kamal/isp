<form method="POST" action="{{ $card['action'] }}">
    @csrf
    @foreach ($card['fields'] as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <button type="submit" class="demo-card">
        <i class="bi bi-{{ $card['icon'] }}" aria-hidden="true"></i>
        <span class="demo-card-body">
            <span class="demo-card-role">{{ __($card['role']) }}</span>
            <span class="demo-card-about">{{ __($card['description']) }}</span>
            <span class="demo-card-login" title="{{ $card['login'] }}">{{ $card['login'] }}</span>
            <span class="demo-card-login">{{ $card['note'] }}</span>
        </span>
    </button>
</form>
