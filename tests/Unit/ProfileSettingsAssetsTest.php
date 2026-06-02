<?php

namespace Tests\Unit;

use Tests\TestCase;

class ProfileSettingsAssetsTest extends TestCase
{
    public function test_settings_page_exposes_profile_visibility_controls(): void
    {
        $template = file_get_contents(resource_path('views/pages/settings/index.blade.php'));
        $stylesheet = file_get_contents(resource_path('css/pages/settings.scss'));
        $script = file_get_contents(resource_path('js/pages/settings.js'));

        $this->assertStringContainsString('st-shell', $template);
        $this->assertStringContainsString('st-sidebar', $template);
        $this->assertStringContainsString('st-nav-item', $template);
        $this->assertStringContainsString('st-main', $template);
        $this->assertStringContainsString('st-content', $template);
        $this->assertStringContainsString('st-card', $template);
        $this->assertStringContainsString('Видимость профиля', $template);
        $this->assertStringContainsString('Показывать общие чаты', $template);
        $this->assertStringContainsString('Показывать общие группы', $template);
        $this->assertStringContainsString('Кто может открыть мой профиль?', $template);
        $this->assertStringContainsString('Показывать ли аватар?', $template);
        $this->assertStringContainsString('.st-shell', $stylesheet);
        $this->assertStringContainsString('.st-sidebar', $stylesheet);
        $this->assertStringContainsString('.st-card', $stylesheet);
        $this->assertStringContainsString('.section-dock', $stylesheet);
        $this->assertStringContainsString('initProfileVisibility', $script);
        $this->assertStringContainsString('/settings/profile/visibility', $script);
    }

    public function test_settings_page_has_responsive_shell_rules(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/settings.scss'));

        $this->assertStringContainsString('@media (max-width: 1100px)', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*1100px\)[\s\S]*\.st-shell\s*\{[\s\S]*grid-template-columns:\s*minmax\(240px,\s*280px\)\s*minmax\(0,\s*1fr\);/m', $stylesheet);

        $this->assertStringContainsString('@media (max-width: 640px)', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*640px\)[\s\S]*body\.settings-page\s*\{[\s\S]*padding:\s*0;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*640px\)[\s\S]*body\.settings-page\s*\{[\s\S]*overflow-y:\s*auto;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*640px\)[\s\S]*\.st-shell\s*\{[\s\S]*grid-template-columns:\s*1fr;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*640px\)[\s\S]*\.st-sidebar\s*\{[\s\S]*max-height:\s*36svh;/m', $stylesheet);
        $this->assertMatchesRegularExpression('/@media\s*\(max-width:\s*640px\)[\s\S]*\.fields-grid,[\s\S]*grid-template-columns:\s*1fr;/m', $stylesheet);
    }

    public function test_settings_icon_gradients_follow_accent_color_tokens(): void
    {
        $stylesheet = file_get_contents(resource_path('css/pages/settings.scss'));
        $normalizedStylesheet = strtolower($stylesheet);

        foreach (['#76d8ff', '#287fcc', '#287fcd', '#123a65'] as $hardcodedBlue) {
            $this->assertStringNotContainsString($hardcodedBlue, $normalizedStylesheet);
        }

        $accentGradientPattern = 'linear-gradient\(\s*145deg,\s*'
            .'color-mix\(in srgb,\s*var\(--accent\)\s*96%,\s*transparent\),\s*'
            .'color-mix\(in srgb,\s*var\(--accent\)\s*60%,\s*#000\s*40%\)\s*58%,\s*'
            .'color-mix\(in srgb,\s*var\(--accent\)\s*30%,\s*#000\s*70%\)\s*'
            .'\)';

        $this->assertMatchesRegularExpression('/\.brand-mark\s*\{[\s\S]*background:\s*[\s\S]*'.$accentGradientPattern.'/m', $stylesheet);
        $this->assertMatchesRegularExpression('/\.st-nav-item\.active\s+\.st-nav-icon,\s*[\s\S]*\.st-nav-item\.is-active\s+\.st-nav-icon\s*\{[\s\S]*background:\s*[\s\S]*'.$accentGradientPattern.'/m', $stylesheet);
    }
}
