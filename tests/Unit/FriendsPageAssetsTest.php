<?php

namespace Tests\Unit;

use Tests\TestCase;

class FriendsPageAssetsTest extends TestCase
{
    public function test_add_by_code_ui_previews_recipient_before_sending_request(): void
    {
        $template = file_get_contents(resource_path('views/pages/friends/index.blade.php'));
        $script = file_get_contents(resource_path('js/pages/friends.js'));
        $stylesheet = file_get_contents(resource_path('css/pages/friends.scss'));

        $this->assertStringContainsString('id="recipientPreview"', $template);
        $this->assertStringContainsString('previewFriendCode', $script);
        $this->assertStringContainsString('scheduleFriendCodePreview(raw);', $script);
        $this->assertStringContainsString('const PREVIEW_DEBOUNCE_MS = 300;', $script);
        $this->assertStringContainsString('"/friends/search"', $script);
        $this->assertStringContainsString('renderCodePreview', $script);
        $this->assertStringContainsString('feed_name', $script);
        $this->assertStringContainsString('.fr-code-preview', $stylesheet);
        $this->assertStringContainsString('&--success', $stylesheet);
        $this->assertStringContainsString('&--error', $stylesheet);
    }

    public function test_add_by_code_ui_locks_send_while_request_is_in_flight(): void
    {
        $script = file_get_contents(resource_path('js/pages/friends.js'));

        $this->assertStringContainsString('let requestInFlight = false;', $script);
        $this->assertStringContainsString('if (requestInFlight) {', $script);
        $this->assertStringContainsString('requestInFlight = true;', $script);
        $this->assertStringContainsString('requestInFlight = false;', $script);
        $this->assertStringContainsString('const canSend = isReady && !requestInFlight;', $script);
    }

    public function test_qr_modal_generated_classes_have_styles(): void
    {
        $script = file_get_contents(resource_path('js/pages/friends.js'));
        $stylesheet = file_get_contents(resource_path('css/pages/friends.scss'));

        foreach (['fc-qr-backdrop', 'fc-qr-modal', 'fc-qr-header', 'fc-qr-img', 'fc-qr-hint'] as $class) {
            $this->assertStringContainsString($class, $script);
            $this->assertStringContainsString(".{$class}", $stylesheet);
        }
    }

    public function test_realtime_request_rows_escape_display_name_and_initial(): void
    {
        $script = file_get_contents(resource_path('js/pages/friends.js'));

        $this->assertStringContainsString('function normalizeDisplayName(value, fallback = \'Друг\')', $script);
        $this->assertStringContainsString('const displayName = normalizeDisplayName(displayNameValue);', $script);
        $this->assertStringContainsString('const safeDisplayName = escapeHtml(displayName);', $script);
        $this->assertStringContainsString('const safeInitial = escapeHtml(initial);', $script);
        $this->assertStringContainsString('${safeInitial}</div>', $script);
        $this->assertStringContainsString('<div class="fr-name">${safeDisplayName}</div>', $script);
    }

    public function test_realtime_request_handler_prefers_display_fields_before_login(): void
    {
        $script = file_get_contents(resource_path('js/pages/friends.js'));

        $this->assertStringContainsString('displayNameFrom(e, [\'sender_pseudonym\', \'sender_display_name\', \'sender_login\'])', $script);
        $this->assertStringContainsString('requestsList.prepend(buildRequestItem(e.friend_request_id, displayName));', $script);
    }

    public function test_realtime_request_rows_normalize_request_id_before_attribute_interpolation(): void
    {
        $script = file_get_contents(resource_path('js/pages/friends.js'));

        $this->assertStringContainsString('function normalizeRequestId(value)', $script);
        $this->assertStringContainsString('const safeRequestId = normalizeRequestId(requestId);', $script);
        $this->assertStringContainsString('item.id = `request-${safeRequestId}`;', $script);
        $this->assertStringContainsString('data-request-id="${safeRequestId}"', $script);
        $this->assertStringNotContainsString('data-request-id="${requestId}"', $script);
    }
}
