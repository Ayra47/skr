<?php

namespace Tests\Feature;

use App\Events\ChatMessageEvent;
use App\Events\MessageEditedEvent;
use App\Events\MessagePinnedEvent;
use App\Jobs\SendPushNotificationJob;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Friend;
use App\Models\Message;
use App\Models\MessageEdit;
use App\Models\User;
use App\Models\UserKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ChatLocalContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_message_persists_metadata_only_and_broadcasts_transient_payload(): void
    {
        Queue::fake([SendPushNotificationJob::class]);

        $sender = $this->user('sender');
        $recipient = $this->user('recipient');
        $this->befriend($sender, $recipient);
        $conversation = Conversation::findOrCreateBetween($sender->id, $recipient->id);
        $payload = $this->encryptedPayload('direct message');

        Event::fake([ChatMessageEvent::class]);

        $this->actingAs($sender)
            ->postJson("/chat/{$conversation->id}/messages", [
                'client_message_id' => 'client-direct-1',
                'encrypted_payload' => $payload,
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $message = Message::query()->latest('id')->firstOrFail();

        $this->assertSame($conversation->id, $message->conversation_id);
        $this->assertSame($sender->id, $message->sender_id);
        $this->assertSame('client-direct-1', $message->client_message_id);
        $this->assertNull($message->encrypted_payload);

        Event::assertDispatched(ChatMessageEvent::class, function (ChatMessageEvent $event) use ($message, $recipient, $payload): bool {
            return $event->message->is($message)
                && $event->recipientId === $recipient->id
                && $event->broadcastWith()['encrypted_payload'] === $payload;
        });

        Queue::assertPushed(SendPushNotificationJob::class, function (SendPushNotificationJob $job): bool {
            return $job->encryptedPayload === '';
        });
    }

    public function test_group_message_persists_metadata_only_and_broadcasts_recipient_payload(): void
    {
        Queue::fake([SendPushNotificationJob::class]);

        $sender = $this->user('sender');
        $member = $this->user('member');
        $conversation = $this->group($sender, [
            $member->id => ConversationMember::ROLE_MEMBER,
        ]);
        $senderPayload = $this->encryptedPayload('sender copy');
        $memberPayload = $this->encryptedPayload('member copy');

        Event::fake([ChatMessageEvent::class]);

        $this->actingAs($sender)
            ->postJson("/chat/{$conversation->id}/messages", [
                'client_message_id' => 'client-group-1',
                'encrypted_payloads' => [
                    (string) $sender->id => $senderPayload,
                    (string) $member->id => $memberPayload,
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $message = Message::query()->latest('id')->firstOrFail();

        $this->assertSame('client-group-1', $message->client_message_id);
        $this->assertNull($message->encrypted_payload);

        Event::assertDispatched(ChatMessageEvent::class, function (ChatMessageEvent $event) use ($message, $member, $memberPayload): bool {
            return $event->message->is($message)
                && $event->recipientId === $member->id
                && $event->broadcastWith()['encrypted_payload'] === $memberPayload;
        });

        Queue::assertPushed(SendPushNotificationJob::class, function (SendPushNotificationJob $job): bool {
            return $job->encryptedPayload === '';
        });
    }

    public function test_message_index_returns_legacy_payloads_but_local_rows_are_metadata_only(): void
    {
        $sender = $this->user('sender');
        $recipient = $this->user('recipient');
        $this->befriend($sender, $recipient);
        $conversation = Conversation::findOrCreateBetween($sender->id, $recipient->id);
        $legacyPayload = $this->encryptedPayload('legacy');
        $localPayload = $this->encryptedPayload('local');

        $legacyMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'encrypted_payload' => $legacyPayload,
            'expires_at' => now()->addMonths(3),
        ]);

        $this->actingAs($sender)
            ->postJson("/chat/{$conversation->id}/messages", [
                'client_message_id' => 'client-local-index',
                'encrypted_payload' => $localPayload,
            ])
            ->assertCreated();

        $localMessage = Message::query()->latest('id')->firstOrFail();

        $this->actingAs($recipient)
            ->getJson("/chat/{$conversation->id}/messages")
            ->assertOk()
            ->assertJsonPath('data.0.id', $legacyMessage->id)
            ->assertJsonPath('data.0.encrypted_payload', $legacyPayload)
            ->assertJsonPath('data.0.content_available', true)
            ->assertJsonPath('data.1.id', $localMessage->id)
            ->assertJsonPath('data.1.encrypted_payload', null)
            ->assertJsonPath('data.1.content_available', false);
    }

    public function test_edits_for_local_messages_do_not_persist_old_or_new_content(): void
    {
        $sender = $this->user('sender');
        $recipient = $this->user('recipient');
        $this->befriend($sender, $recipient);
        $conversation = Conversation::findOrCreateBetween($sender->id, $recipient->id);
        $oldPayload = $this->encryptedPayload('old local');
        $newPayload = $this->encryptedPayload('new local');

        $this->actingAs($sender)
            ->postJson("/chat/{$conversation->id}/messages", [
                'client_message_id' => 'client-edit-1',
                'encrypted_payload' => $oldPayload,
            ])
            ->assertCreated();

        $message = Message::query()->latest('id')->firstOrFail();

        Event::fake([MessageEditedEvent::class]);

        $this->actingAs($sender)
            ->patchJson("/chat/{$conversation->id}/messages/{$message->id}", [
                'encrypted_payload' => $newPayload,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $message->refresh();
        $edit = MessageEdit::query()->where('message_id', $message->id)->firstOrFail();

        $this->assertNull($message->encrypted_payload);
        $this->assertNull($edit->encrypted_payload);

        Event::assertDispatched(MessageEditedEvent::class, function (MessageEditedEvent $event) use ($message, $recipient, $newPayload): bool {
            return $event->message->is($message)
                && $event->recipientId === $recipient->id
                && $event->broadcastWith()['encrypted_payload'] === $newPayload;
        });

        $this->actingAs($recipient)
            ->getJson("/chat/{$conversation->id}/messages/{$message->id}/edits")
            ->assertOk()
            ->assertJsonPath('data.0.encrypted_payload', null)
            ->assertJsonPath('data.0.content_available', false);
    }

    public function test_pins_for_local_messages_do_not_expose_payloads(): void
    {
        $sender = $this->user('sender');
        $recipient = $this->user('recipient');
        $this->befriend($sender, $recipient);
        $conversation = Conversation::findOrCreateBetween($sender->id, $recipient->id);

        $this->actingAs($sender)
            ->postJson("/chat/{$conversation->id}/messages", [
                'client_message_id' => 'client-pin-1',
                'encrypted_payload' => $this->encryptedPayload('pin me'),
            ])
            ->assertCreated();

        $message = Message::query()->latest('id')->firstOrFail();

        Event::fake([MessagePinnedEvent::class]);

        $this->actingAs($sender)
            ->postJson("/chat/{$conversation->id}/messages/{$message->id}/pin")
            ->assertOk()
            ->assertJsonPath('success', true);

        Event::assertDispatched(MessagePinnedEvent::class, function (MessagePinnedEvent $event) use ($message, $recipient): bool {
            return $event->messageId === $message->id
                && $event->recipientId === $recipient->id
                && $event->broadcastWith()['encrypted_payload'] === null
                && $event->broadcastWith()['content_available'] === false;
        });

        $this->actingAs($recipient)
            ->getJson("/chat/{$conversation->id}/pins")
            ->assertOk()
            ->assertJsonPath('data.0.message_id', $message->id)
            ->assertJsonPath('data.0.encrypted_payload', null)
            ->assertJsonPath('data.0.content_available', false);
    }

    public function test_chat_storage_settings_default_and_server_fallback_are_device_only(): void
    {
        $user = $this->user('settings-user');

        $this->actingAs($user)
            ->getJson('/chat/settings')
            ->assertOk()
            ->assertJsonPath('storage_preference', 'device');

        UserKey::create([
            'user_id' => $user->id,
            'public_key_jwk' => '{}',
            'storage_preference' => 'server',
        ]);

        $this->actingAs($user)
            ->postJson('/chat/settings', ['storage_preference' => 'server'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('storage_preference', 'device');

        $this->assertDatabaseHas('user_keys', [
            'user_id' => $user->id,
            'storage_preference' => 'device',
        ]);
    }

    private function encryptedPayload(string $plaintext): string
    {
        return json_encode([
            'iv' => base64_encode('123456789012'),
            'ciphertext' => base64_encode($plaintext),
        ], JSON_THROW_ON_ERROR);
    }

    private function user(string $login): User
    {
        return User::factory()->create([
            'login' => $login,
            'name' => $login,
            'pseudonym' => $login,
            'email' => null,
        ]);
    }

    private function befriend(User $first, User $second): void
    {
        Friend::create(['user_id' => $first->id, 'friend_id' => $second->id]);
        Friend::create(['user_id' => $second->id, 'friend_id' => $first->id]);
    }

    /**
     * @param  array<int, string>  $members
     */
    private function group(User $owner, array $members = []): Conversation
    {
        $conversation = Conversation::create([
            'type' => Conversation::TYPE_GROUP,
            'title' => 'Group',
        ]);

        ConversationMember::create([
            'conversation_id' => $conversation->id,
            'user_id' => $owner->id,
            'role' => ConversationMember::ROLE_OWNER,
            'joined_at' => now(),
        ]);

        foreach ($members as $userId => $role) {
            ConversationMember::create([
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
                'role' => $role,
                'joined_at' => now(),
            ]);
        }

        return $conversation;
    }
}
