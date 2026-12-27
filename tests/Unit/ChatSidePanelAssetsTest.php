<?php

namespace Tests\Unit;

use Tests\TestCase;

class ChatSidePanelAssetsTest extends TestCase
{
    public function test_chat_exposes_side_panel_info_and_emoji_tabs(): void
    {
        $template = file_get_contents(resource_path('views/pages/chat/index.blade.php'));
        $shell = file_get_contents(resource_path('views/components/app-shell.blade.php'));
        $shellStyles = file_get_contents(resource_path('css/components/app-shell.scss'));
        $script = file_get_contents(resource_path('js/pages/chat/emoji.ts'));
        $messages = file_get_contents(resource_path('js/pages/chat/messages.ts'));
        $events = file_get_contents(resource_path('js/pages/chat/events.ts'));

        $this->assertStringContainsString('id="chatSidePanel"', $template);
        $this->assertStringContainsString('has-panel', $shell);
        $this->assertStringContainsString('&.has-panel', $shellStyles);
        $this->assertStringContainsString('grid-template-columns: var(--app-sidebar-width) minmax(0, 1fr) auto;', $shellStyles);
        $this->assertStringContainsString('min-height: 100dvh;', $shellStyles);
        $this->assertStringContainsString('align-self: stretch;', file_get_contents(resource_path('css/pages/chat.scss')));
        $this->assertStringContainsString('min-height: 0;', file_get_contents(resource_path('css/pages/chat.scss')));
        $this->assertStringContainsString('overflow-y: auto;', file_get_contents(resource_path('css/pages/chat.scss')));
        $this->assertStringNotContainsString('panel.style.overflow = "visible"', $script);
        $this->assertStringNotContainsString('id="groupManageBtn"', $template);
        $this->assertStringContainsString('data-latest-payload', $template);
        $this->assertStringNotContainsString('зашифровано', $template);
        $this->assertStringContainsString('data-side-panel-tab="info"', $template);
        $this->assertStringContainsString('data-side-panel-tab="emoji"', $template);
        $this->assertStringContainsString('общение с человеком', $template);
        $this->assertStringContainsString('hydrateConversationPreviews', file_get_contents(resource_path('js/pages/chat.js')));
        $this->assertStringContainsString('hydrateConversationPreviews', $messages);
        $this->assertStringNotContainsString('>зашифровано<', $messages);
        $this->assertStringContainsString('initSidePanelTabs', $script);
        $this->assertStringContainsString('group-invite-card', $messages);
        $this->assertStringContainsString('group-invites-count', $messages);
        $this->assertStringContainsString('group-title-inline', $messages);
        $this->assertStringContainsString('groupTitleEditBtn', $messages);
        $this->assertStringNotContainsString('group-panel-section group-title-edit', $messages);
        $this->assertStringNotContainsString('groupRenameBtn', $messages);
        $this->assertStringContainsString('saveGroupTitle', $events);
        $this->assertStringContainsString('Постоянная ссылка', $messages);
        $this->assertStringContainsString('groupRoleBadge', $messages);
        $this->assertStringNotContainsString('member.role === "admin" ? "админ" : "участник"', $messages);
        $this->assertStringContainsString('group-avatar-camera', $messages);
        $this->assertStringContainsString('group-avatar-camera', file_get_contents(resource_path('css/pages/chat.scss')));
        $this->assertStringContainsString('openChatHeaderInfoPanel', $events);
        $this->assertStringContainsString('target.closest(".chat-header-tools")', $events);
        $this->assertStringContainsString('closest("#groupAvatarBtn")', $events);
        $this->assertStringContainsString('groupInfoAvatar', $events);
        $this->assertStringContainsString('toggleMemberActionPopup', $events);
        $this->assertStringContainsString('group-member-row--actions-open', file_get_contents(resource_path('css/pages/chat.scss')));
    }

    public function test_local_chat_content_assets_keep_transient_payloads_on_device(): void
    {
        $messages = file_get_contents(resource_path('js/pages/chat/messages.ts'));
        $websocket = file_get_contents(resource_path('js/pages/chat/websocket.ts'));
        $globalNotifications = file_get_contents(resource_path('js/global-notifications.js'));

        $this->assertStringNotContainsString('getStoragePreference()', $messages);
        $this->assertStringContainsString('await IDB.putMessage({ ...e, conversation_id: e.conversation_id });', $websocket);
        $this->assertStringContainsString('persistLocalContentPatch(msgId, state.currentConvId!, localPayload, result.edited_at)', $messages);
        $this->assertStringContainsString('persistLocalContentPatch(e.id, e.conversation_id, e.encrypted_payload, e.edited_at)', $websocket);
        $this->assertStringContainsString('encryptedPayloadForMessage(pin.message_id, pin.encrypted_payload)', $messages);
        $this->assertStringContainsString("await idbPut('messages', {", $globalNotifications);
        $this->assertStringContainsString("listen('.chat.message.edited'", $globalNotifications);
        $this->assertStringContainsString('idbPatchMessageContent(e.id, e.conversation_id, e.encrypted_payload, e.edited_at)', $globalNotifications);
    }

    public function test_chat_ui_send_paths_post_and_keep_client_message_ids(): void
    {
        $messages = file_get_contents(resource_path('js/pages/chat/messages.ts'));

        $this->assertStringContainsString('function newClientMessageId(): string', $messages);
        $this->assertStringContainsString('clientMessageId: string;', $messages);
        $this->assertStringContainsString('const clientMessageId = newClientMessageId();', $messages);
        $this->assertStringContainsString(
            'body: { client_message_id: clientMessageId, encrypted_payloads: encryptedPayloads },',
            $messages,
        );
        $this->assertStringContainsString(
            'body: { client_message_id: clientMessageId, encrypted_payload: payload },',
            $messages,
        );
        $this->assertSame(5, substr_count($messages, 'client_message_id: data.client_message_id ?? clientMessageId'));
        $this->assertStringContainsString('client_message_id: newClientMessageId(),', $messages);
    }

    public function test_chat_rows_are_navigation_capable_for_mobile_without_breaking_desktop_split_pane(): void
    {
        $template = file_get_contents(resource_path('views/pages/chat/index.blade.php'));
        $events = file_get_contents(resource_path('js/pages/chat/events.ts'));
        $entrypoint = file_get_contents(resource_path('js/pages/chat.js'));

        $this->assertStringContainsString('<a class="conversation-item row-btn conversation-row"', $template);
        $this->assertStringContainsString('href="{{ route(\'chats.index\', [\'conversation\' => $conv->id]) }}"', $template);
        $this->assertStringContainsString('href="{{ route(\'chats.index\', [\'with\' => $friend->id, \'login\' => $friend->pseudonym]) }}"', $template);

        $this->assertStringContainsString('function isMobileChatViewport(): boolean', $events);
        $this->assertStringContainsString('if (isMobileChatViewport() && item instanceof HTMLAnchorElement) {', $events);
        $this->assertStringContainsString('e.preventDefault();', $events);

        $this->assertStringContainsString('await startChatWithFriend(withUserId, partnerLogin);', $entrypoint);
        $this->assertStringNotContainsString('el.click();', $entrypoint);
    }
}
