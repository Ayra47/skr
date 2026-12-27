@props([
    'title' => 'skr',
    'vite' => [],
])

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    @include('partials.accent-style')
    @livewireStyles
    @if(! empty($vite))
        @vite($vite)
    @endif
    <script>
        window.Laravel = {
            userId: @json(Auth::id()),
        };
    </script>
    @isset($head){{ $head }}@endisset
</head>

<body>
    <div @class([
        'app-shell',
        'has-aside' => isset($aside),
        'has-panel' => isset($panel),
    ])>
        {{ $sidebar }}

        <main class="app-main">
            <div class="app-scroll">
                {{ $slot }}
            </div>
        </main>

        @isset($aside)
            <aside class="app-aside">
                {{ $aside }}
            </aside>
        @endisset

        @isset($panel){{ $panel }}@endisset
    </div>

    @auth
        @php
            $mobileNavItems = [
                [
                    'route' => route('feed.index'),
                    'label' => 'Лента',
                    'active' => request()->routeIs('feed.*'),
                    'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1" fill="currentColor" stroke="none"/></svg>',
                ],
                [
                    'route' => route('chats.index'),
                    'label' => 'Чаты',
                    'active' => request()->routeIs('chats.*'),
                    'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-7.6 8.5 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 8-8h.5a8.5 8.5 0 0 1 8 8z"/></svg>',
                ],
                [
                    'route' => route('communities.index'),
                    'label' => 'Сообщества',
                    'active' => request()->routeIs('communities.*'),
                    'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="3"/><circle cx="16" cy="8" r="3"/><circle cx="12" cy="16" r="3"/><path d="M5 18c.8-1.4 2.1-2.2 3.8-2.4"/><path d="M19 18c-.8-1.4-2.1-2.2-3.8-2.4"/></svg>',
                ],
                [
                    'route' => route('friends.index'),
                    'label' => 'Друзья',
                    'active' => request()->routeIs('friends.*'),
                    'icon' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M15 20v-1.5a3.5 3.5 0 0 0-3.5-3.5h-5A3.5 3.5 0 0 0 3 18.5V20"/><circle cx="9" cy="8" r="3.5"/><path d="M21 20v-1.3a3.4 3.4 0 0 0-2.6-3.3"/><path d="M16.5 5a3.5 3.5 0 0 1 0 6"/></svg>',
                ],
            ];
        @endphp

        <nav class="mobile-bottom-nav" aria-label="Мобильная навигация">
            @foreach($mobileNavItems as $item)
                <a
                    href="{{ $item['route'] }}"
                    class="mobile-bottom-nav-link {{ $item['active'] ? 'is-active' : '' }}"
                    @if($item['active']) aria-current="page" @endif
                >
                    <span class="mobile-bottom-nav-icon" aria-hidden="true">{!! $item['icon'] !!}</span>
                    <span class="mobile-bottom-nav-label">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    @endauth

    @isset($after){{ $after }}@endisset
    @livewireScripts
</body>

</html>
