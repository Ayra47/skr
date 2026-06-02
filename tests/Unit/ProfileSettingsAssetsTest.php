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
}
