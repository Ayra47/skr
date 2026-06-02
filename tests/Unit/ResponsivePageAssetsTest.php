<?php

namespace Tests\Unit;

use Tests\TestCase;

class ResponsivePageAssetsTest extends TestCase
{
    public function test_auth_pages_have_mobile_width_and_scroll_guards(): void
    {
        foreach (['login.scss', 'register.scss'] as $fileName) {
            $stylesheet = file_get_contents(resource_path("css/pages/{$fileName}"));

            $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*768px\)[\s\S]*body\s*\{[\s\S]*overflow-x:\s*hidden;[\s\S]*overflow-y:\s*auto;/m', $stylesheet);
            $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*768px\)[\s\S]*body\s*\{[\s\S]*align-items:\s*flex-start;/m', $stylesheet);
            $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.container\s*\{[\s\S]*max-width:\s*calc\(100vw\s*-\s*24px\);/m', $stylesheet);
            $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.container\s*\{[\s\S]*padding:\s*1\.55rem\s+1\.2rem\s+1\.35rem;/m', $stylesheet);
            $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.glow-amber,\s*[\s\S]*\.glow-blue\s*\{[\s\S]*max-width:\s*100vw;/m', $stylesheet);
            $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*768px\)[\s\S]*\.glow-amber\s*\{[\s\S]*left:\s*0;[\s\S]*width:\s*min\(600px,\s*100vw\);/m', $stylesheet);
            $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*768px\)[\s\S]*\.glow-blue\s*\{[\s\S]*right:\s*0;[\s\S]*width:\s*min\(500px,\s*100vw\);/m', $stylesheet);
        }
    }

    public function test_forgot_password_backup_code_textarea_uses_auth_input_styling(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/login.scss'));

        $this->assertMatchesRegularExpression('/textarea\[name="backup_code"\]\s*\{[\s\S]*width:\s*100%;[\s\S]*min-width:\s*0;[\s\S]*background:\s*var\(--panel-2\);/m', $stylesheet);
        $this->assertMatchesRegularExpression('/textarea\[name="backup_code"\]\s*\{[\s\S]*border:\s*1px\s+solid\s+var\(--border\);[\s\S]*border-radius:\s*12px;/m', $stylesheet);
    }

    public function test_status_page_mobile_rules_prevent_horizontal_overflow(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/status.scss'));

        $this->assertMatchesRegularExpression('/html\s*\{[\s\S]*overflow-x:\s*clip;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/body\.st-body\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*overflow-x:\s*clip;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.st-bg-glow\s*\{[\s\S]*width:\s*min\(800px,\s*calc\(100%\s*-\s*24px\)\);[\s\S]*contain:\s*paint;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.st-wrap\s*\{[\s\S]*width:\s*100%;[\s\S]*overflow-x:\s*clip;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.st-hero\s*\{[\s\S]*overflow:\s*clip;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.st-hero-glow\s*\{[\s\S]*inset:\s*0;[\s\S]*width:\s*100%;[\s\S]*height:\s*100%;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.st-wrap\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*padding:\s*24px\s+12px\s+64px;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.st-hero\s*\{[\s\S]*padding:\s*22px\s+16px;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.st-hero-glow\s*\{[\s\S]*display:\s*none;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.st-card\s*\{[\s\S]*min-width:\s*0;[\s\S]*padding:\s*16px;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.st-comp-bars-row\s*\{[\s\S]*flex-direction:\s*column;[\s\S]*align-items:\s*stretch;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.st-comp-status\s*\{[\s\S]*min-width:\s*0;[\s\S]*justify-content:\s*flex-start;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*600px\)[\s\S]*\.st-canary-sig-val,\s*[\s\S]*\.st-canary-history-sig\s*\{[\s\S]*overflow-wrap:\s*anywhere;/m', $stylesheet);
    }

    public function test_feed_mobile_shell_and_composer_can_shrink_without_document_overflow(): void
    {
        $shellStylesheet = file_get_contents(resource_path('css/components/app-shell.scss'));
        $feedStylesheet = file_get_contents(resource_path('css/pages/feed.scss'));

        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*body\s*\{[\s\S]*overflow-x:\s*hidden;/m', $shellStylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.app-shell\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $shellStylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.fd-shelves\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $feedStylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.fd-content\s*\{[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $feedStylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.feed-composer\s*\{[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;[\s\S]*overflow-x:\s*clip;/m', $feedStylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.feed-visibility-toggle,\s*[\s\S]*\.feed-lifetime-toggle\s*\{[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $feedStylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.feed-visibility-toggle label,\s*[\s\S]*\.feed-lifetime-toggle label\s*\{[\s\S]*flex:\s*1\s+1\s+0;[\s\S]*min-width:\s*0;/m', $feedStylesheet);
    }

    public function test_feed_small_mobile_visual_rules_keep_filters_and_composer_compact(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/feed.scss'));
        $smallMobileStart = strpos($stylesheet, '@media (max-width: 480px)');
        $smallMobileEnd = strpos($stylesheet, '@media (max-width: 360px)', $smallMobileStart);

        $this->assertNotFalse($smallMobileStart);
        $this->assertNotFalse($smallMobileEnd);

        $smallMobileStylesheet = substr($stylesheet, $smallMobileStart, $smallMobileEnd - $smallMobileStart);

        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.fd-shelf\s*\{[\s\S]*min-height:\s*34px;[\s\S]*border-radius:\s*999px;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.fd-shelf-icon\s*\{[\s\S]*width:\s*18px;[\s\S]*height:\s*18px;[\s\S]*background:\s*transparent;[\s\S]*box-shadow:\s*none;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.feed-composer\s*\{[\s\S]*padding:\s*13px;[\s\S]*border-color:\s*var\(--border-2\);[\s\S]*box-shadow:\s*inset\s+0\s+1px\s+var\(--overlay-3\);/m', $smallMobileStylesheet);
        $this->assertMatchesRegularExpression('/\.feed-composer-actions\s*\{[\s\S]*gap:\s*6px;[\s\S]*padding-top:\s*9px;[\s\S]*margin-top:\s*6px;[\s\S]*border-top:\s*1px\s+solid\s+var\(--border-2\);/m', $smallMobileStylesheet);
        $this->assertMatchesRegularExpression('/\.feed-file-button span,\s*[\s\S]*\.feed-poll-toggle,\s*[\s\S]*\.feed-whisper-toggle\s*\{[\s\S]*height:\s*30px;[\s\S]*padding:\s*0\s+9px;[\s\S]*border-color:\s*transparent;[\s\S]*background:\s*var\(--overlay-3\);/m', $smallMobileStylesheet);
        $this->assertMatchesRegularExpression('/\.feed-visibility-toggle,\s*[\s\S]*\.feed-lifetime-toggle\s*\{[\s\S]*width:\s*auto;[\s\S]*flex:\s*1\s+1\s+150px;[\s\S]*border-color:\s*transparent;[\s\S]*background:\s*var\(--overlay-3\);/m', $smallMobileStylesheet);
        $this->assertMatchesRegularExpression('/\.feed-submit\s*\{[\s\S]*width:\s*auto;[\s\S]*flex:\s*1\s+1\s+118px;[\s\S]*height:\s*30px;[\s\S]*border-radius:\s*999px;/m', $smallMobileStylesheet);
        $this->assertMatchesRegularExpression('/\.feed-composer \.feed-avatar\s*\{[\s\S]*display:\s*none;/m', $smallMobileStylesheet);
        $this->assertMatchesRegularExpression('/\.feed-visibility-toggle span,\s*[\s\S]*\.feed-lifetime-toggle span\s*\{[\s\S]*white-space:\s*nowrap;/m', $smallMobileStylesheet);
    }

    public function test_feed_attachment_file_inputs_are_clipped_without_affecting_layout_width(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/feed.scss'));

        $this->assertMatchesRegularExpression('/\.feed-file-button\s*\{[\s\S]*position:\s*relative;[\s\S]*overflow:\s*hidden;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.feed-file-button input\s*\{[\s\S]*position:\s*absolute;[\s\S]*width:\s*1px;[\s\S]*height:\s*1px;[\s\S]*overflow:\s*hidden;[\s\S]*clip-path:\s*inset\(50%\);/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.feed-file-button input:focus-visible \+ span\s*\{[\s\S]*border-color:\s*color-mix\(in srgb,\s*var\(--accent\)\s*42%,\s*transparent\);/m', $stylesheet);
    }

    public function test_app_shell_exposes_mobile_only_bottom_navigation(): void
    {
        $template = file_get_contents(resource_path('views/components/app-shell.blade.php'));
        $stylesheet = file_get_contents(resource_path('css/components/app-shell.scss'));

        $this->assertStringContainsString('mobile-bottom-nav', $template);
        $this->assertStringContainsString('aria-label="Мобильная навигация"', $template);
        $this->assertStringContainsString("route('feed.index')", $template);
        $this->assertStringContainsString("route('chats.index')", $template);
        $this->assertStringContainsString("route('communities.index')", $template);
        $this->assertStringContainsString("route('friends.index')", $template);
        $this->assertStringContainsString('Лента', $template);
        $this->assertStringContainsString('Чаты', $template);
        $this->assertStringContainsString('Сообщества', $template);
        $this->assertStringContainsString('Друзья', $template);

        $this->assertMatchesRegularExpression('/\.mobile-bottom-nav\s*\{[\s\S]*display:\s*none;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*body\s*\{[\s\S]*padding-bottom:\s*calc\(8px\s*\+\s*var\(--mobile-bottom-nav-height\)\s*\+\s*env\(safe-area-inset-bottom\)\);/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.mobile-bottom-nav\s*\{[\s\S]*position:\s*fixed;[\s\S]*left:\s*8px;[\s\S]*right:\s*8px;[\s\S]*bottom:\s*max\(8px,\s*env\(safe-area-inset-bottom\)\);[\s\S]*display:\s*grid;[\s\S]*grid-template-columns:\s*repeat\(4,\s*minmax\(0,\s*1fr\)\);/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.mobile-bottom-nav-link\s*\{[\s\S]*min-width:\s*0;[\s\S]*height:\s*48px;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.mobile-bottom-nav-label\s*\{[\s\S]*white-space:\s*nowrap;[\s\S]*overflow:\s*hidden;[\s\S]*text-overflow:\s*ellipsis;/m', $stylesheet);
    }

    public function test_app_sidebar_mobile_profile_menu_holds_personal_links(): void
    {
        $template = file_get_contents(resource_path('views/components/app-sidebar.blade.php'));
        $stylesheet = file_get_contents(resource_path('css/components/app-shell.scss'));

        $this->assertStringContainsString('mobile-profile-menu', $template);
        $this->assertStringContainsString('data-profile-menu-root', $template);
        $this->assertStringContainsString('data-profile-menu-toggle', $template);
        $this->assertStringContainsString('data-profile-menu', $template);
        $this->assertStringContainsString("route('notifications.index')", $template);
        $this->assertStringContainsString("route('settings.index')", $template);
        $this->assertStringContainsString("route('bookmarks.index')", $template);
        $this->assertStringContainsString("route('profiles.show', \$mobileNavUser)", $template);
        $this->assertStringContainsString('Уведомления', $template);
        $this->assertStringContainsString('Настройки', $template);
        $this->assertStringContainsString('Закладки', $template);
        $this->assertStringContainsString('Профиль', $template);

        $this->assertMatchesRegularExpression('/\.mobile-profile-menu\s*\{[\s\S]*display:\s*none;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.mobile-profile-menu\s*\{[\s\S]*display:\s*block;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.mobile-profile-menu\s+\.profile-menu\s*\{[\s\S]*top:\s*calc\(100%\s*\+\s*8px\);[\s\S]*bottom:\s*auto;/m', $stylesheet);
    }

    public function test_app_sidebar_mobile_profile_menu_escapes_shell_clipping(): void
    {
        $stylesheet = file_get_contents(resource_path('css/components/app-shell.scss'));

        $this->assertStringContainsString(<<<'CSS'
    .app-sidebar {
        width: 100%;
        min-width: 0;
        max-width: none;
        height: auto;
        overflow: visible;
        position: relative;
        border-right: none;
CSS, $stylesheet);

        $this->assertStringContainsString(<<<'CSS'
    .app-sidebar-header {
        position: relative;
        z-index: 340;
        overflow: visible;
CSS, $stylesheet);

        $this->assertStringContainsString(<<<'CSS'
    .mobile-profile-menu {
        position: relative;
        z-index: 350;
        display: block;
CSS, $stylesheet);

        $this->assertStringContainsString(<<<'CSS'
    .mobile-profile-menu .profile-menu {
        top: calc(100% + 8px);
        bottom: auto;
        right: 0;
        z-index: 360;
        width: min(224px, calc(100vw - 20px));
        max-height: min(240px, calc(100dvh - 96px - var(--mobile-bottom-nav-height) - env(safe-area-inset-bottom)));
        overflow-y: auto;
CSS, $stylesheet);
    }

    public function test_chat_mobile_composer_accounts_for_fixed_bottom_navigation(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/chat.scss'));

        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.input-area\s*\{[\s\S]*padding:\s*10px\s+10px\s+calc\(12px\s*\+\s*var\(--mobile-bottom-nav-height\)\s*\+\s*env\(safe-area-inset-bottom\)\);/m', $stylesheet);
    }

    public function test_chat_mobile_index_hides_empty_detail_pane_and_keeps_list_full_width(): void
    {
        $template = file_get_contents(resource_path('views/pages/chat/index.blade.php'));
        $stylesheet = file_get_contents(resource_path('css/pages/chat.scss'));

        $this->assertStringContainsString('chat-pane--mobile-list-state', $template);
        $this->assertStringContainsString('chat-pane--mobile-detail-state', $template);

        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*body:has\(\.chat-pane--mobile-list-state\)\s+\.app-main\s*\{[\s\S]*display:\s*none;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*body:has\(\.chat-pane--mobile-list-state\)\s+#noChatSelected\s*\{[\s\S]*display:\s*none;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*body:has\(\.chat-pane--mobile-list-state\)\s+\.conversation-list\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*padding:\s*8px\s+10px\s+calc\(16px\s*\+\s*var\(--mobile-bottom-nav-height\)\s*\+\s*env\(safe-area-inset-bottom\)\);/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*body:has\(\.chat-pane--mobile-list-state\)\s+\.conversation-item\s*\{[\s\S]*justify-content:\s*flex-start;[\s\S]*width:\s*100%;[\s\S]*min-width:\s*0;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*body:has\(\.chat-pane--mobile-list-state\)\s+\.conv-info,\s*[\s\S]*body:has\(\.chat-pane--mobile-list-state\)\s+\.conv-time\s*\{[\s\S]*display:\s*block;/m', $stylesheet);
    }

    public function test_auth_pages_clip_decorative_glows_at_the_root_viewport(): void
    {
        foreach (['login.scss', 'register.scss'] as $fileName) {
            $stylesheet = file_get_contents(resource_path("css/pages/{$fileName}"));

            $this->assertMatchesRegularExpression('/html\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*overflow-x:\s*clip;/m', $stylesheet);
            $this->assertMatchesRegularExpression('/body\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*overflow-x:\s*clip;[\s\S]*overflow-y:\s*hidden;/m', $stylesheet);
            $this->assertMatchesRegularExpression('/\.glow\s*\{[\s\S]*position:\s*fixed;[\s\S]*max-width:\s*calc\(100vw\s*-\s*24px\);[\s\S]*contain:\s*paint;/m', $stylesheet);
        }
    }

    public function test_communities_index_mobile_content_wraps_inside_shell(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/communities.scss'));

        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.community-scroll,\s*[\s\S]*\.community-content\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.community-content\s*\{[\s\S]*overflow-x:\s*clip;[\s\S]*padding:\s*24px\s+12px\s+50px;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.community-header-row,\s*[\s\S]*\.community-header-sub,\s*[\s\S]*\.community-tools\s*\{[\s\S]*min-width:\s*0;[\s\S]*flex-wrap:\s*wrap;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.community-filter-tabs\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*flex-wrap:\s*wrap;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.community-search-bar\s*\{[\s\S]*flex-basis:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*720px\)[\s\S]*\.community-card\s*\{[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*640px\)[\s\S]*\.modal-box\s*\{[\s\S]*width:\s*100%;[\s\S]*max-width:\s*100%;[\s\S]*min-width:\s*0;/m', $stylesheet);
    }
}
