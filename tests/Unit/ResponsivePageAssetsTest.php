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

    public function test_feed_attachment_file_inputs_are_clipped_without_affecting_layout_width(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/feed.scss'));

        $this->assertMatchesRegularExpression('/\.feed-file-button\s*\{[\s\S]*position:\s*relative;[\s\S]*overflow:\s*hidden;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.feed-file-button input\s*\{[\s\S]*position:\s*absolute;[\s\S]*width:\s*1px;[\s\S]*height:\s*1px;[\s\S]*overflow:\s*hidden;[\s\S]*clip-path:\s*inset\(50%\);/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.feed-file-button input:focus-visible \+ span\s*\{[\s\S]*border-color:\s*color-mix\(in srgb,\s*var\(--accent\)\s*42%,\s*transparent\);/m', $stylesheet);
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
