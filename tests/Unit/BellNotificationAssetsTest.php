<?php

namespace Tests\Unit;

use Tests\TestCase;

class BellNotificationAssetsTest extends TestCase
{
    public function test_render_row_escapes_notification_title_and_body(): void
    {
        $script = file_get_contents(resource_path('js/bell.js'));

        $this->assertStringContainsString('function escapeHtml(value)', $script);
        $this->assertStringContainsString('el.textContent = value ?? \'\';', $script);
        $this->assertStringContainsString('return el.innerHTML;', $script);
        $this->assertStringContainsString('const safeTitle = escapeHtml(item.title);', $script);
        $this->assertStringContainsString('const safeBody = escapeHtml(item.body);', $script);
        $this->assertStringContainsString('${safeTitle}</span>', $script);
        $this->assertStringContainsString('${safeBody}</div>', $script);
        $this->assertStringNotContainsString('el.innerHTML = value', $script);
        $this->assertStringNotContainsString('${item.title}</span>', $script);
        $this->assertStringNotContainsString('${item.body}</div>', $script);
    }

    public function test_friend_request_realtime_title_prefers_pseudonym_and_display_name(): void
    {
        $script = file_get_contents(resource_path('js/bell.js'));

        $this->assertStringContainsString('displayNameFrom(e, [\'sender_pseudonym\', \'sender_display_name\', \'sender_login\'])', $script);
        $this->assertStringContainsString('title: `${senderName} отправил запрос в друзья`,', $script);
    }

    public function test_friend_accepted_realtime_title_uses_receiver_display_keys(): void
    {
        $script = file_get_contents(resource_path('js/bell.js'));

        $this->assertStringContainsString('displayNameFrom(e, [\'receiver_pseudonym\', \'receiver_display_name\', \'receiver_login\'])', $script);
        $this->assertStringContainsString('title: `${receiverName} принял ваш запрос`,', $script);
        $this->assertStringNotContainsString('title: `${e.sender_login ?? \'Друг\'} принял ваш запрос`,', $script);
    }
}
