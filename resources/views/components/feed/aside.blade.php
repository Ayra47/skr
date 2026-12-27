@php
    $user = auth()->user();
    $friendIds = $user->friendIds();
    $friends = \App\Models\User::query()
        ->whereIn('id', $friendIds)
        ->select(['id', 'login', 'avatar'])
        ->orderBy('login')
        ->take(20)
        ->get();
@endphp

@if($friends->isNotEmpty())
    <div class="fd-right-section">
        <div class="fd-right-label">друзья</div>
        @foreach($friends as $friend)
            <a href="{{ route('chats.index') }}" class="fd-friend-row" data-friend-id="{{ $friend->id }}">
                <div class="fd-friend-avatar">
                    @if($friend->avatar)
                        <img src="/storage/{{ $friend->avatar }}" alt="">
                    @else
                        {{ mb_strtoupper(mb_substr($friend->login, 0, 1)) }}
                    @endif
                </div>
                <span class="fd-friend-name">{{ $friend->login }}</span>
                <span class="fd-friend-dot" data-friend-dot="{{ $friend->id }}"></span>
            </a>
        @endforeach
    </div>
@endif

<div class="fd-right-section fd-quick-start" aria-labelledby="fd-quick-start-title">
    <div class="fd-right-label" id="fd-quick-start-title">Быстрый старт</div>
    <div class="fd-quick-start-card">
        <p>Пять быстрых действий, чтобы лента стала полезной.</p>
        <nav class="fd-quick-start-links" aria-label="Быстрый старт">
            <a href="#fd-composer" class="fd-quick-start-link">Написать пост</a>
            <a href="{{ route('friends.index') }}" wire:navigate class="fd-quick-start-link">Добавить друзей</a>
            <a href="{{ route('communities.index') }}" wire:navigate class="fd-quick-start-link">Создать или найти сообщество</a>
            <a href="{{ route('settings.index') }}#section-security" wire:navigate class="fd-quick-start-link">Безопасность и восстановление</a>
            <a href="{{ route('status.index') }}" class="fd-quick-start-link">Состояние сервиса</a>
        </nav>
    </div>
</div>

<div class="fd-security-strip">
    <span class="fd-security-dot"></span>
    e2e · реакции анонимны · 256-bit
</div>
