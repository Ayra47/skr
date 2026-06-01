<?php

namespace Tests\Feature;

use App\Events\FriendRequestAcceptedEvent;
use App\Models\FriendCode;
use App\Models\FriendRequest;
use App\Models\User;
use App\Notifications\FriendRequestAccepted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FriendInviteFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_join_invite_preserves_intent_through_password_login_and_sends_request(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $visitor = User::factory()->create([
            'password' => 'secret-password',
        ]);
        $friendCode = $this->activeFriendCodeFor($owner, '1200000001');

        $this->get(route('friends.join', $friendCode->code))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('friends.join', $friendCode->code));

        $this->post(route('login'), [
            'login' => $visitor->login,
            'password' => 'secret-password',
        ])->assertRedirect(route('friends.join', $friendCode->code));

        $this->get(route('friends.join', $friendCode->code))
            ->assertRedirect(route('friends.index'))
            ->assertSessionHas('join_success', 'Запрос в друзья отправлен.');

        $this->assertDatabaseHas('friend_requests', [
            'sender_id' => $visitor->id,
            'receiver_id' => $owner->id,
            'friend_code_id' => $friendCode->id,
            'status' => 'pending',
        ]);
    }

    public function test_registration_after_invite_redirects_to_intended_invite_url(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $friendCode = $this->activeFriendCodeFor($owner, '1200000002');

        $this->get(route('friends.join', $friendCode->code))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('friends.join', $friendCode->code));

        $this->post(route('register'), [
            'login' => 'fresh-invite-user',
            'pseudonym' => 'fresh-invite-user',
            'password' => 'safe-password-123',
            'password_confirmation' => 'safe-password-123',
        ])->assertRedirect(route('friends.join', $friendCode->code));

        $registeredUser = User::query()->where('login', 'fresh-invite-user')->firstOrFail();

        $this->get(route('friends.join', $friendCode->code))
            ->assertRedirect(route('friends.index'))
            ->assertSessionHas('join_success', 'Запрос в друзья отправлен.');

        $this->assertDatabaseHas('friend_requests', [
            'sender_id' => $registeredUser->id,
            'receiver_id' => $owner->id,
            'friend_code_id' => $friendCode->id,
            'status' => 'pending',
        ]);
    }

    public function test_search_by_code_previews_recipient_feed_name_without_consuming_code(): void
    {
        $owner = User::factory()->create([
            'login' => 'invite-owner',
            'pseudonym' => 'quiet-moss-123',
        ]);
        $visitor = User::factory()->create();
        $friendCode = $this->activeFriendCodeFor($owner, '1200000003');

        $this->actingAs($visitor)
            ->postJson(route('friends.search'), ['code' => $friendCode->code])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.id', $owner->id)
            ->assertJsonPath('user.login', $owner->login)
            ->assertJsonPath('user.pseudonym', 'quiet-moss-123')
            ->assertJsonPath('user.feed_name', 'quiet-moss-123');

        $friendCode->refresh();

        $this->assertFalse($friendCode->is_blocked);
        $this->assertFalse($friendCode->is_used);
        $this->assertNull($friendCode->used_at);
        $this->assertDatabaseMissing('friend_requests', [
            'sender_id' => $visitor->id,
            'receiver_id' => $owner->id,
        ]);
    }

    public function test_self_code_is_rejected_by_preview_send_and_join_link(): void
    {
        $owner = User::factory()->create();
        $friendCode = $this->activeFriendCodeFor($owner, '1200000004');

        $this->actingAs($owner)
            ->postJson(route('friends.search'), ['code' => $friendCode->code])
            ->assertOk()
            ->assertJson([
                'success' => false,
                'message' => 'Нельзя добавить самого себя.',
            ]);

        $this->actingAs($owner)
            ->postJson(route('friends.request'), ['code' => $friendCode->code])
            ->assertOk()
            ->assertJson([
                'success' => false,
                'message' => 'Нельзя добавить самого себя.',
            ]);

        $this->actingAs($owner)
            ->get(route('friends.join', $friendCode->code))
            ->assertRedirect(route('friends.index'))
            ->assertSessionHas('join_error', 'Нельзя добавить самого себя.');

        $friendCode->refresh();

        $this->assertFalse($friendCode->is_blocked);
        $this->assertFalse($friendCode->is_used);
        $this->assertDatabaseMissing('friend_requests', [
            'sender_id' => $owner->id,
            'receiver_id' => $owner->id,
        ]);
    }

    public function test_request_consumes_code_and_decline_does_not_make_it_reusable(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $sender = User::factory()->create();
        $secondSender = User::factory()->create();
        $friendCode = $this->activeFriendCodeFor($owner, '1200000005');

        $this->actingAs($sender)
            ->postJson(route('friends.request'), ['code' => $friendCode->code])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Запрос в друзья отправлен',
            ]);

        $friendCode->refresh();

        $this->assertTrue($friendCode->is_blocked);
        $this->assertTrue($friendCode->is_used);
        $this->assertNotNull($friendCode->used_at);

        $friendRequest = FriendRequest::query()
            ->where('sender_id', $sender->id)
            ->where('receiver_id', $owner->id)
            ->firstOrFail();

        $this->actingAs($owner)
            ->postJson(route('friends.request.decline'), ['request_id' => $friendRequest->id])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Запрос отклонён',
            ]);

        $friendCode->refresh();

        $this->assertTrue($friendCode->is_blocked);
        $this->assertTrue($friendCode->is_used);

        $this->actingAs($secondSender)
            ->postJson(route('friends.request'), ['code' => $friendCode->code])
            ->assertOk()
            ->assertJson([
                'success' => false,
                'message' => 'Код уже использован.',
            ]);

        $this->assertDatabaseMissing('friend_requests', [
            'sender_id' => $secondSender->id,
            'receiver_id' => $owner->id,
        ]);
    }

    public function test_join_link_shows_clear_errors_for_missing_expired_used_and_invalidated_codes(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $expiredCode = $this->expiredFriendCodeFor($owner, '1200000006');
        $usedCode = $this->usedFriendCodeFor($owner, '1200000007');
        $invalidatedCode = $this->invalidatedFriendCodeFor($owner, '1200000008');

        $this->actingAs($visitor)
            ->get(route('friends.join', '9999999999'))
            ->assertRedirect(route('friends.index'))
            ->assertSessionHas('join_error', 'Код не найден.');

        $this->actingAs($visitor)
            ->get(route('friends.join', $expiredCode->code))
            ->assertRedirect(route('friends.index'))
            ->assertSessionHas('join_error', 'Срок действия кода истёк.');

        $this->actingAs($visitor)
            ->get(route('friends.join', $usedCode->code))
            ->assertRedirect(route('friends.index'))
            ->assertSessionHas('join_error', 'Код уже использован.');

        $this->actingAs($visitor)
            ->get(route('friends.join', $invalidatedCode->code))
            ->assertRedirect(route('friends.index'))
            ->assertSessionHas('join_error', 'Код уже недействителен.');
    }

    public function test_friend_acceptance_notifies_requester_once_on_requester_private_channel(): void
    {
        Notification::fake();
        Event::fake([
            FriendRequestAcceptedEvent::class,
        ]);

        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $friendRequest = FriendRequest::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'status' => 'pending',
        ]);

        $this->actingAs($receiver)
            ->postJson(route('friends.request.accept'), ['request_id' => $friendRequest->id])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Запрос принят',
            ]);

        Notification::assertSentToTimes($sender, FriendRequestAccepted::class, 1);
        Notification::assertSentTo($sender, FriendRequestAccepted::class, function (FriendRequestAccepted $notification) use ($receiver, $sender): bool {
            $channels = $notification->broadcastOn();

            return $notification->receiver->is($receiver)
                && $notification->via($sender) === ['database', 'broadcast']
                && $notification->broadcastAs() === 'friend.accepted'
                && count($channels) === 1
                && (string) $channels[0] === 'private-user.'.$sender->id;
        });
        Event::assertNotDispatched(FriendRequestAcceptedEvent::class);
    }

    public function test_friend_code_lookup_routes_are_throttled_after_normal_retry_budget(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->actingAs($user)
                ->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
                ->postJson(route('friends.search'), ['code' => '9999999999'])
                ->assertOk()
                ->assertJson([
                    'success' => false,
                    'message' => 'Код не найден.',
                ]);
        }

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->postJson(route('friends.search'), ['code' => '9999999999'])
            ->assertTooManyRequests();

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
            ->postJson(route('friends.search'), ['code' => '9999999999'])
            ->assertTooManyRequests();
    }

    public function test_friend_request_submit_has_separate_throttle_budget_from_preview_lookup(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $user = User::factory()->create();
        $friendCode = $this->activeFriendCodeFor($owner, '1200000009');

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->actingAs($user)
                ->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
                ->postJson(route('friends.search'), ['code' => '9999999999'])
                ->assertOk();
        }

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
            ->postJson(route('friends.search'), ['code' => '9999999999'])
            ->assertTooManyRequests();

        $this->actingAs($user)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.77'])
            ->postJson(route('friends.request'), ['code' => $friendCode->code])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Запрос в друзья отправлен',
            ]);
    }

    private function activeFriendCodeFor(User $user, string $code): FriendCode
    {
        return FriendCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    private function expiredFriendCodeFor(User $user, string $code): FriendCode
    {
        return FriendCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'expires_at' => now()->subMinute(),
        ]);
    }

    private function usedFriendCodeFor(User $user, string $code): FriendCode
    {
        return FriendCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'is_used' => true,
            'is_blocked' => true,
            'expires_at' => now()->addMinutes(5),
            'used_at' => now()->subMinute(),
        ]);
    }

    private function invalidatedFriendCodeFor(User $user, string $code): FriendCode
    {
        return FriendCode::create([
            'user_id' => $user->id,
            'code' => $code,
            'is_blocked' => true,
            'expires_at' => now()->addMinutes(5),
        ]);
    }
}
