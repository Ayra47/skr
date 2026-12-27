{{--
    Standard sidebar: header / body / footer slots.
    If no `footer` slot is provided, the default <x-app-sidebar-footer /> is rendered.
--}}
@php
    $mobileNavUser = auth()->user();
@endphp

<aside class="app-sidebar">
    @isset($header)
        <div class="app-sidebar-header">
            {{ $header }}
            @auth
                <div class="mobile-profile-menu profile-menu-wrap" data-profile-menu-root>
                    <button
                        class="mobile-profile-trigger profile-menu-toggle"
                        type="button"
                        data-profile-menu-toggle
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-label="Открыть меню профиля"
                    >
                        <span class="mobile-profile-avatar" aria-hidden="true">
                            @if($mobileNavUser->avatar)
                                <img src="/storage/{{ $mobileNavUser->avatar }}" alt="">
                            @else
                                {{ mb_strtoupper(mb_substr($mobileNavUser->feedName(), 0, 1)) }}
                            @endif
                        </span>
                    </button>

                    <div class="profile-menu" data-profile-menu role="menu" hidden>
                        <a href="{{ route('notifications.index') }}" role="menuitem">
                            <span class="profile-menu-item-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                            </span>
                            Уведомления
                        </a>
                        <a href="{{ route('settings.index') }}" role="menuitem">
                            <span class="profile-menu-item-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1z"/></svg>
                            </span>
                            Настройки
                        </a>
                        <a href="{{ route('bookmarks.index') }}" role="menuitem">
                            <span class="profile-menu-item-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                            </span>
                            Закладки
                        </a>
                        <a href="{{ route('profiles.show', $mobileNavUser) }}" role="menuitem">
                            <span class="profile-menu-item-icon" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21a8 8 0 0 0-16 0"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            Профиль
                        </a>
                    </div>
                </div>
            @endauth
        </div>
    @endisset

    @isset($body)
        <div class="app-sidebar-body">
            {{ $body }}
        </div>
    @endisset

    <div class="app-sidebar-footer">
        {{ $footer ?? '' }}
        @if(! isset($footer))
            <x-app-sidebar-footer />
        @endif
    </div>
</aside>
