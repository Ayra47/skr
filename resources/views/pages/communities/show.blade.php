@php
    $user = Auth::user();
    $isActiveMember = $membership?->status === \App\Models\CommunityMember::STATUS_ACTIVE;
    $canCompose = (bool) ($canCompose ?? false);
    $canManageSettings = (bool) ($canManageSettings ?? false);
    $memberRoleActions = $memberRoleActions ?? [];
    $memberLimitReached = (bool) ($memberLimitReached ?? false);
    $settingsVisibilityOptions = $settingsVisibilityOptions ?? [];
    $settingsInvitePolicyOptions = $settingsInvitePolicyOptions ?? [];
    $settingsTtlOptions = $settingsTtlOptions ?? [];
    $settingsMemberLimitOptions = $settingsMemberLimitOptions ?? [];
    $communityAvatarUrl = $community->avatar_path ? asset('storage/'.$community->avatar_path) : null;
    $visibilityLabel = match ($community->visibility) {
        \App\Models\Community::VISIBILITY_PUBLIC => 'публичное',
        \App\Models\Community::VISIBILITY_HIDDEN => 'скрытое',
        default => 'приватное',
    };
    $joinModeLabel = match ($community->join_mode) {
        \App\Models\Community::JOIN_OPEN => 'свободный вход',
        \App\Models\Community::JOIN_REQUEST => 'по заявке',
        default => 'по приглашению',
    };
    $roleLabel = match ($membership?->role) {
        \App\Models\CommunityMember::ROLE_OWNER => 'owner',
        \App\Models\CommunityMember::ROLE_ADMIN => 'admin',
        \App\Models\CommunityMember::ROLE_MODERATOR => 'mod',
        \App\Models\CommunityMember::ROLE_MEMBER => 'member',
        default => 'observer',
    };
    $activeMembers = $members->where('status', \App\Models\CommunityMember::STATUS_ACTIVE);
    $onlineCount = $activeMembers
        ->filter(fn ($member) => $member->user_id === Auth::id() || $member->last_seen_at?->gt(now()->subMinutes(10)))
        ->count();
    $topicGlyphs = [
        'общее' => '#',
        'general' => '#',
        'announcements' => '!',
        'объявления' => '!',
        'отчёты' => '%',
        'отчеты' => '%',
        'reports' => '%',
        'вопросы' => '?',
        'questions' => '?',
        'ссылки' => '/',
        'links' => '/',
        'post-quantum' => 'pq',
        'архив' => '..',
        'archive' => '..',
    ];
    $topicDisplayNames = [
        'general' => 'общее',
        'announcements' => 'объявления',
        'reports' => 'отчёты',
        'questions' => 'вопросы',
        'links' => 'ссылки',
        'archive' => 'архив',
    ];
    $topicDisplayName = fn ($name) => $topicDisplayNames[mb_strtolower((string) $name)] ?? $name;
    $monthNamesLower = [
        1 => 'январь',
        2 => 'февраль',
        3 => 'март',
        4 => 'апрель',
        5 => 'май',
        6 => 'июнь',
        7 => 'июль',
        8 => 'август',
        9 => 'сентябрь',
        10 => 'октябрь',
        11 => 'ноябрь',
        12 => 'декабрь',
    ];
    $createdLabel = $community->created_at
        ? $monthNamesLower[(int) $community->created_at->format('n')].' '.$community->created_at->format('Y')
        : 'только что';
    $ttlLabel = match ((int) ($community->default_post_ttl_seconds ?? 0)) {
        3600 => 'ttl 1ч',
        86400 => 'ttl 24ч',
        604800 => 'ttl 7д',
        default => $community->default_post_ttl_seconds ? 'ttl '.round($community->default_post_ttl_seconds / 3600).'ч' : 'ttl ∞',
    };
    $postsToday = $community->posts()->where('created_at', '>=', now()->startOfDay())->count();
    $communityDescription = $community->description ?: 'ротация, верификация, всё про криптографию. малое сообщество — аккуратно с приглашениями.';
    $selectedTopicName = $topicDisplayName($selectedTopic?->name ?? 'общее');
    $selectedTopicDescription = $selectedTopic?->description ?: 'общие вопросы';
    $selectedTopicGlyph = $topicGlyphs[mb_strtolower($selectedTopicName)] ?? '#';
    $viewerName = $user?->pseudonym ?: $user?->login ?: 'you';
    $viewerInitial = mb_strtoupper(mb_substr($viewerName, 0, 1));
    $postLifetimeOptions = [
        '3600' => '1 ч',
        '86400' => '24 ч',
        '604800' => '7 дн',
        '' => '∞',
    ];
    $defaultPostLifetime = $community->default_post_ttl_seconds === null ? '' : (string) $community->default_post_ttl_seconds;
    $defaultPostLifetime = array_key_exists($defaultPostLifetime, $postLifetimeOptions) ? $defaultPostLifetime : '86400';
    $pollVotedOptionIds = $pollVotedOptionIds ?? [];
    $formatBytes = function (?int $bytes): string {
        $bytes = (int) ($bytes ?? 0);

        if ($bytes >= 1024 * 1024) {
            return round($bytes / 1024 / 1024, 1).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    };
@endphp

<x-app-shell :title="$community->name.' · skr'" :vite="['resources/js/pages/communities.js']">
    <x-slot:sidebar>
        <x-app-sidebar>
            <x-slot:header>
                <a href="{{ route('communities.index') }}" class="app-brand" style="text-decoration:none">
                    <div class="app-brand-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="10" width="16" height="11" rx="2.5" />
                            <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                        </svg>
                    </div>
                    <div class="app-brand-info">
                        <p class="app-brand-name">сообщества</p>
                        <span class="app-brand-sub">{{ $community->name }}</span>
                    </div>
                </a>
                <a href="{{ route('communities.index') }}" class="app-icon-btn" title="Назад к сообществам" aria-label="Назад к сообществам">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5" />
                        <path d="M11 18l-6-6 6-6" />
                    </svg>
                </a>
            </x-slot:header>

            <x-slot:body>
                <section class="cm-sidebar-summary" aria-label="Сводка сообщества">
                    <div class="cm-sidebar-eyebrow">{{ $visibilityLabel }} · {{ $joinModeLabel }}</div>
                    <h2>{{ $community->member_count }} участников</h2>
                    <p>{{ $postsToday }} сегодня / {{ $community->post_count }} всего</p>
                </section>

                <div class="cm-topics-header">
                    <span class="cm-topics-label">ТЕМЫ</span>
                    <span class="cm-topics-count">{{ $topics->count() }}</span>
                    @if ($canManageTopics)
                        <details class="cm-topic-create">
                            <summary class="cm-topics-add" title="Создать тему" aria-label="Создать тему">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.9" stroke-linecap="round">
                                    <path d="M12 5v14M5 12h14" />
                                </svg>
                            </summary>
                            <form method="POST" action="{{ route('communities.topics.store', $community) }}" class="community-form cm-topic-form">
                                @csrf
                                <label>
                                    <span>Название темы</span>
                                    <input name="name" type="text" placeholder="Название темы" required maxlength="100">
                                </label>
                                <label>
                                    <span>Описание</span>
                                    <textarea name="description" rows="2" placeholder="Описание"></textarea>
                                </label>
                                <button type="submit" class="cm-primary-btn">Создать тему</button>
                            </form>
                        </details>
                    @endif
                </div>

                <nav class="cm-topics-list" aria-label="Список тем">
                    @foreach ($topics as $topic)
                        @php
                            $topicKey = mb_strtolower($topic->name);
                            $topicLabel = $topicDisplayName($topic->name);
                            $topicGlyph = $topicGlyphs[$topicKey] ?? $topicGlyphs[mb_strtolower($topicLabel)] ?? mb_strtoupper(mb_substr($topicLabel, 0, 1));
                        @endphp
                        <div class="cm-topic-row {{ $selectedTopic?->is($topic) ? 'is-active' : '' }}">
                            <a class="cm-topic-btn" href="{{ route('communities.show', ['community' => $community, 'topic' => $topic->id]) }}">
                                <span class="cm-topic-hash">{{ $topicGlyph }}</span>
                                <span class="cm-topic-name">{{ $topicLabel }}</span>
                                @if ($topicKey === 'post-quantum')
                                    <span class="cm-topic-new">new</span>
                                @elseif ($topic->post_count > 0)
                                    <span class="cm-topic-badge">{{ $topic->post_count }}</span>
                                @endif
                            </a>
                            @if ($canManageTopics && ! $topic->is_system && ! $topic->is_archived)
                                <form method="POST" action="{{ route('communities.topics.archive', $topic) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="cm-topic-archive" title="Архивировать" aria-label="Архивировать тему">×</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </nav>
            </x-slot:body>
        </x-app-sidebar>
    </x-slot:sidebar>

    <div class="community-detail-page">
        @if (session('community_status'))
            <div class="cm-toast cm-toast-success">{{ session('community_status') }}</div>
        @endif

        @if ($errors->any())
            <div class="cm-toast cm-toast-error">{{ $errors->first() }}</div>
        @endif

        <section class="cm-hero" aria-label="Сообщество {{ $community->name }}">
            @if ($communityAvatarUrl)
                <img class="cm-hero-avatar cm-hero-avatar-img" src="{{ $communityAvatarUrl }}" alt="{{ $community->name }}">
            @else
                <div class="cm-hero-avatar" aria-hidden="true">◇</div>
            @endif

            <div class="cm-hero-copy">
                <div class="cm-breadcrumb">
                    <a href="{{ route('communities.index') }}">Сообщества</a>
                    <span>/</span>
                    <span>{{ mb_strtolower($community->name) }}</span>
                </div>
                <div class="cm-title-line">
                    <h1>{{ mb_strtolower($community->name) }}</h1>
                    <span class="cm-visibility-pill">{{ $visibilityLabel }}</span>
                </div>
                <p>{{ $communityDescription }}</p>
                <div class="cm-meta-row" aria-label="Статистика сообщества">
                    <span>{{ $community->member_count }} участников</span>
                    <span>{{ $postsToday }} сегодня</span>
                    <span>{{ $createdLabel }}</span>
                    <span>{{ $ttlLabel }}</span>
                    @if ($community->member_limit)
                        <span>{{ $activeMembers->count() }}/{{ $community->member_limit }} лимит</span>
                    @endif
                    <span>{{ $membership?->status ?? 'observer' }} · {{ $roleLabel }}</span>
                </div>
                @if ($memberLimitReached)
                    <div class="cm-full-state">Лимит участников достигнут</div>
                @endif
            </div>

            <div class="cm-hero-actions" aria-label="Действия сообщества">
                @if (! $membership)
                    @if ($memberLimitReached)
                        <span class="cm-primary-btn is-disabled">Мест нет</span>
                    @elseif ($community->join_mode === \App\Models\Community::JOIN_OPEN)
                        <form method="POST" action="{{ route('communities.join', $community) }}">
                            @csrf
                            <button type="submit" class="cm-primary-btn">Подписаться</button>
                        </form>
                    @elseif ($community->join_mode === \App\Models\Community::JOIN_REQUEST)
                        <form method="POST" action="{{ route('communities.join-requests.store', $community) }}">
                            @csrf
                            <input type="hidden" name="message" value="Запрос из интерфейса сообщества">
                            <button type="submit" class="cm-primary-btn">Запросить вход</button>
                        </form>
                    @else
                        <span class="cm-primary-btn is-disabled">Нужен инвайт</span>
                    @endif
                    <a class="cm-ghost-btn" href="{{ route('communities.index') }}">Сообщества</a>
                @else
                    @if ($canInvite)
                        <a class="cm-primary-btn" href="#communityInvitePanel">Пригласить</a>
                    @else
                        <span class="cm-primary-btn is-disabled">Пригласить</span>
                    @endif
                    <button type="button" class="cm-ghost-btn">Отписаться</button>
                @endif
                <a class="cm-icon-btn" href="{{ route('notifications.index') }}" title="Уведомления" aria-label="Уведомления">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" />
                        <path d="M13.7 21a2 2 0 0 1-3.4 0" />
                    </svg>
                </a>
            </div>
        </section>

        <section class="cm-center" aria-label="Лента темы">
            <article class="cm-topic-hdr">
                <span class="cm-topic-hdr-icon">{{ $selectedTopicGlyph }}</span>
                <div>
                    <h2>{{ $selectedTopicName }}</h2>
                    <p>{{ $selectedTopicDescription }}</p>
                </div>
                @if ($selectedTopic?->is_archived)
                    <span class="cm-topic-state">архив</span>
                @endif
            </article>

            <section class="cm-composer" aria-label="Создать пост">
                @if ($canCompose)
                    <form method="POST" action="{{ route('communities.topics.posts.store', [$community, $selectedTopic]) }}" class="community-form cm-compose-form" enctype="multipart/form-data" data-community-post-composer>
                        @csrf
                        <div class="cm-composer-main">
                            <span class="cm-composer-avatar">{{ $viewerInitial }}</span>
                            <div class="cm-composer-field">
                                <textarea name="body" rows="2" maxlength="5000" placeholder="Поделитесь чем-то с сообществом…" data-community-post-textarea></textarea>

                                <div class="cm-attachment-previews" data-community-post-attachment-previews hidden></div>
                            </div>
                        </div>
                        <div class="cm-composer-actions">
                            <label class="cm-file-button">
                                <input type="file" name="attachments[]" data-community-post-attachment multiple accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mov,.pdf,.txt,.md,.zip">
                                <span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                                    Фото
                                </span>
                            </label>

                            <label class="cm-file-button">
                                <input type="file" name="attachments[]" data-community-post-attachment multiple accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mov,.pdf,.txt,.md,.zip">
                                <span>
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                                    Файл
                                </span>
                            </label>

                            <button class="cm-poll-toggle" type="button" data-community-post-poll-toggle aria-pressed="false">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="13" width="4" height="8" rx="1"/><rect x="10" y="8" width="4" height="13" rx="1"/><rect x="17" y="3" width="4" height="18" rx="1"/></svg>
                                Опрос
                            </button>

                            <div class="cm-lifetime-toggle" role="radiogroup" aria-label="Время жизни поста">
                                @foreach ($postLifetimeOptions as $value => $label)
                                    <label>
                                        <input type="radio" name="ttl_seconds" value="{{ $value }}" @checked($defaultPostLifetime === $value)>
                                        <span>{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <button type="submit" class="cm-publish-btn" data-community-post-submit disabled>
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13"/><path d="m22 2-7 20-4-9-9-4 20-7z"/></svg>
                                Опубликовать
                            </button>
                        </div>

                        <div class="cm-poll-composer" data-community-post-poll-panel hidden>
                            <input type="hidden" name="poll_enabled" value="0" data-community-post-poll-enabled>
                            <div class="cm-poll-composer-header">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="13" width="4" height="8" rx="1"/><rect x="10" y="8" width="4" height="13" rx="1"/><rect x="17" y="3" width="4" height="18" rx="1"/></svg>
                                <span>Опрос</span>
                            </div>
                            <div class="cm-poll-options" data-community-post-poll-options>
                                <div class="cm-poll-option-row">
                                    <input class="cm-poll-option-input" type="text" name="poll_options[]" maxlength="100" placeholder="Вариант 1">
                                </div>
                                <div class="cm-poll-option-row">
                                    <input class="cm-poll-option-input" type="text" name="poll_options[]" maxlength="100" placeholder="Вариант 2">
                                </div>
                            </div>
                            <button class="cm-poll-add" type="button" data-community-post-poll-add>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                                Добавить вариант
                            </button>
                            <div class="cm-poll-settings">
                                <div class="cm-poll-mode" role="radiogroup" aria-label="Тип опроса">
                                    <label class="is-active">
                                        <input type="radio" name="poll_mode" value="{{ \App\Models\Poll::MODE_SINGLE }}" checked hidden>
                                        Один
                                    </label>
                                    <label>
                                        <input type="radio" name="poll_mode" value="{{ \App\Models\Poll::MODE_MULTIPLE }}" hidden>
                                        Несколько
                                    </label>
                                </div>
                                <label class="cm-poll-max">
                                    <span>Макс.</span>
                                    <input type="number" name="poll_max_choices" min="2" max="10" placeholder="любое">
                                </label>
                                <div class="cm-poll-expires" role="radiogroup" aria-label="Время жизни опроса">
                                    @foreach (['12h' => '12ч', '24h' => '24ч', '7d' => '7д', 'never' => '∞'] as $value => $label)
                                        <label class="{{ $value === 'never' ? 'is-active' : '' }}">
                                            <input type="radio" name="poll_closes_in" value="{{ $value }}" @checked($value === 'never') hidden>
                                            {{ $label }}
                                        </label>
                                    @endforeach
                                    <label>
                                        <input type="radio" name="poll_closes_in" value="custom" hidden>
                                        Дата
                                    </label>
                                </div>
                                <input type="datetime-local" name="poll_closes_at" class="cm-poll-datetime" data-community-post-poll-date hidden>
                            </div>
                        </div>
                    </form>
                @else
                    <div class="cm-composer-main">
                        <span class="cm-composer-avatar">{{ $viewerInitial }}</span>
                        <div class="cm-composer-field is-locked">
                            <span># {{ $selectedTopicName }}</span>
                            <p>
                                @if (! $isActiveMember)
                                    только участники сообщества видят эти посты
                                @elseif ($selectedTopic?->is_archived)
                                    тема в архиве, публикация закрыта
                                @elseif (! $selectedTopic)
                                    пока нет активной темы
                                @else
                                    публикация ограничена модераторами
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="cm-composer-actions">
                        <div class="cm-composer-tools" aria-label="Тип вложения">
                            <span>Фото</span>
                            <span>Файл</span>
                            <span>Опрос</span>
                            <span>24 ч</span>
                        </div>
                        <button type="button" class="cm-publish-btn" data-community-post-submit-disabled disabled>Опубликовать</button>
                    </div>
                @endif
            </section>

            @if (! $isActiveMember)
                <div class="cm-empty">
                    <p>только участники сообщества видят эти посты</p>
                </div>
            @else
                <div class="cm-post-list">
                    @forelse ($posts as $post)
                        @php
                            $postMember = $members->firstWhere('user_id', $post->user_id);
                            $authorName = $community->hide_real_names
                                ? ($postMember?->pseudonym ?: $postMember?->community_display_name ?: 'velvet-tide-'.$post->user_id)
                                : ($post->author?->pseudonym ?: $post->author?->login ?: 'velvet-tide-'.$post->user_id);
                            $authorInitial = mb_strtoupper(mb_substr($authorName, 0, 1));
                            $reactionCount = $post->reaction_count > 0 ? '+'.$post->reaction_count : '0';
                            $commentCount = $post->comment_count + $post->reply_count;
                            $attachmentCount = $post->attachments_count;
                        @endphp
                        <article class="cm-post">
                            <header>
                                <span class="cm-post-avatar">{{ $authorInitial }}</span>
                                <div>
                                    <strong>{{ $post->isPlaintext() ? $authorName : 'Encrypted post' }}</strong>
                                    <span>{{ $post->created_at?->diffForHumans() }}</span>
                                </div>
                            </header>
                            @if ($post->isPlaintext())
                                <p>{{ $post->body }}</p>
                            @else
                                <p>{{ $authorName }}</p>
                            @endif
                            @include('livewire.partials.feed-attachments-gallery', [
                                'attachments' => $post->files,
                                'formatBytes' => $formatBytes,
                                'post' => $post,
                                'attachmentRouteName' => 'communities.posts.attachments.show',
                            ])
                            @if ($post->relationLoaded('poll') && $post->poll !== null)
                                @include('livewire.partials.feed-poll', [
                                    'poll' => $post->poll,
                                    'postId' => $post->id,
                                    'votedOptionIds' => $pollVotedOptionIds[$post->poll->id] ?? [],
                                    'voteRouteName' => 'communities.posts.poll.vote',
                                    'cancelVoteRouteName' => 'communities.posts.poll.vote.cancel',
                                ])
                            @endif
                            <footer>
                                <span class="cm-reaction-pill">{{ $reactionCount }}</span>
                                <span class="cm-reaction-pill">{{ $commentCount }}</span>
                                <span class="cm-reaction-pill">{{ $attachmentCount }}</span>
                                <small>реакции включены</small>
                            </footer>
                        </article>
                    @empty
                        <div class="cm-empty">
                            <p>пока нет постов</p>
                        </div>
                    @endforelse
                </div>
            @endif
        </section>
    </div>

    <x-slot:aside>
        <section class="cm-members" aria-label="Участники">
            <div class="cm-members-header">
                <div class="cm-members-title">
                    <h3>Участники</h3>
                    <span>{{ $activeMembers->count() }}</span>
                    <strong>{{ $onlineCount }} в сети</strong>
                </div>
                <p>публичные отпечатки и роли</p>
            </div>

            <label class="cm-members-search">
                <span aria-hidden="true">⌕</span>
                <input type="search" placeholder="поиск" data-community-member-search>
            </label>

            <div class="cm-members-list" data-community-member-list>
                @forelse ($members as $member)
                    @php
                        $memberName = $member->pseudonym ?: $member->community_display_name ?: $member->user->pseudonym ?: $member->user->login ?: 'node-'.$member->user_id;
                        $memberFingerprint = $member->public_key_fingerprint
                            ? mb_substr($member->public_key_fingerprint, 0, 4).' · '.mb_substr($member->public_key_fingerprint, -4)
                            : 'fp-'.str_pad((string) $member->user_id, 4, '0', STR_PAD_LEFT).' · '.mb_substr(md5((string) $member->user_id), 0, 4);
                        $isSelf = $member->user_id === Auth::id();
                        $memberOnline = $isSelf || $member->last_seen_at?->gt(now()->subMinutes(10));
                        $memberRoleLabel = match ($member->role) {
                            \App\Models\CommunityMember::ROLE_OWNER, \App\Models\CommunityMember::ROLE_ADMIN => 'admin',
                            \App\Models\CommunityMember::ROLE_MODERATOR => 'mod',
                            default => null,
                        };
                        $roleActions = $memberRoleActions[$member->id] ?? ['can_promote' => false, 'can_demote' => false];
                    @endphp
                    <div class="cm-member-row {{ $isSelf ? 'is-you' : '' }}" data-community-member="{{ mb_strtolower($memberName.' '.$memberFingerprint.' '.$member->role) }}">
                        <span class="cm-member-avatar" style="--member-hue: {{ (($loop->index * 47) + 186) % 360 }};">
                            {{ mb_strtoupper(mb_substr($memberName, 0, 1)) }}
                        </span>
                        <span class="cm-member-main">
                            <strong>{{ $memberName }}</strong>
                            <small>{{ $memberFingerprint }}</small>
                        </span>
                        <span class="cm-member-meta">
                            <i class="{{ $memberOnline ? 'is-online' : '' }}" aria-hidden="true"></i>
                            @if ($memberRoleLabel)
                                <em>{{ $memberRoleLabel }}</em>
                            @endif
                            @if ($isSelf)
                                <em>you</em>
                            @endif
                        </span>
                        @if ($roleActions['can_promote'] || $roleActions['can_demote'])
                            <span class="cm-member-role-actions">
                                @if ($roleActions['can_promote'])
                                    <form method="POST" action="{{ route('communities.members.promote', [$community, $member]) }}">
                                        @csrf
                                        <button type="submit">Сделать админом</button>
                                    </form>
                                @endif
                                @if ($roleActions['can_demote'])
                                    <form method="POST" action="{{ route('communities.members.demote', [$community, $member]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Убрать админа</button>
                                    </form>
                                @endif
                            </span>
                        @endif
                    </div>
                @empty
                    <p class="cm-muted">участников пока нет</p>
                @endforelse
            </div>
        </section>

        <p class="cm-fingerprint-note">fingerprint — публичный отпечаток ключа</p>

        @if ($canManageSettings)
            @php
                $currentTtl = $community->default_post_ttl_seconds === null ? '' : (string) $community->default_post_ttl_seconds;
                $currentMemberLimit = $community->member_limit === null ? '' : (string) $community->member_limit;
            @endphp
            <section class="cm-settings-panel" aria-label="Настройки сообщества">
                <h2>Настройки сообщества</h2>
                <form method="POST" action="{{ route('communities.settings.update', $community) }}" class="community-form cm-settings-form" enctype="multipart/form-data" data-community-settings-form data-active-members="{{ $activeMembers->count() }}">
                    @csrf
                    @method('PATCH')

                    <label class="cm-settings-avatar-field">
                        <span>Фото</span>
                        <input name="avatar" type="file" accept="image/jpeg,image/png,image/gif,image/webp" data-community-avatar-input>
                        <span class="cm-settings-avatar-preview" data-community-avatar-preview>
                            @if ($communityAvatarUrl)
                                <img src="{{ $communityAvatarUrl }}" alt="">
                            @else
                                {{ mb_strtoupper(mb_substr($community->name, 0, 1)) }}
                            @endif
                        </span>
                    </label>

                    <label>
                        <span>Описание</span>
                        <textarea name="description" rows="3" maxlength="2000">{{ old('description', $community->description) }}</textarea>
                    </label>

                    <label>
                        <span>Кто может приглашать</span>
                        <select name="invite_policy">
                            @foreach ($settingsInvitePolicyOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('invite_policy', $community->invite_policy) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        <span>Видимость</span>
                        <select name="visibility">
                            @foreach ($settingsVisibilityOptions as $value => $label)
                                <option value="{{ $value }}" @selected(old('visibility', $community->visibility) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        <span>Срок жизни постов</span>
                        <select name="default_post_ttl_seconds">
                            @foreach ($settingsTtlOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('default_post_ttl_seconds', $currentTtl) === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label>
                        <span>Лимит участников</span>
                        <select name="member_limit" data-community-member-limit>
                            @foreach ($settingsMemberLimitOptions as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('member_limit', $currentMemberLimit) === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <p class="cm-settings-warning" data-community-member-limit-warning hidden></p>

                    <button type="submit" class="cm-primary-btn">Сохранить настройки</button>
                </form>
            </section>
        @endif

        @if ($canInvite)
            <section class="cm-invite-panel" id="communityInvitePanel">
                <h2>Пригласить друга</h2>
                <form method="POST" action="{{ route('communities.direct-invites.store', $community) }}" class="community-form">
                    @csrf
                    <label>
                        <span>Друг или user id</span>
                        <input name="invitee_id" type="number" list="community-friends-list" placeholder="user id" required>
                        <datalist id="community-friends-list">
                            @foreach ($friends as $friend)
                                <option value="{{ $friend->id }}">{{ $friend->pseudonym ?: $friend->login }}</option>
                            @endforeach
                        </datalist>
                    </label>
                    <label>
                        <span>Сообщение</span>
                        <textarea name="message" rows="2" maxlength="500"></textarea>
                    </label>
                    <label>
                        <span>Истекает</span>
                        <input name="expires_at" type="datetime-local">
                    </label>
                    <button type="submit" class="cm-primary-btn">Отправить</button>
                </form>
            </section>
        @endif
    </x-slot:aside>
</x-app-shell>
