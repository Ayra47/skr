<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\CommunityDirectInvite;
use App\Models\CommunityFile;
use App\Models\CommunityInvite;
use App\Models\CommunityJoinRequest;
use App\Models\CommunityKeyEpoch;
use App\Models\CommunityMember;
use App\Models\CommunityPost;
use App\Models\CommunityTopic;
use App\Models\Friend;
use App\Models\Poll;
use App\Models\User;
use App\Models\UserDeviceKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityHttpTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Auth guard
    // -------------------------------------------------------------------------

    public function test_unauthenticated_user_cannot_access_community_routes(): void
    {
        $community = Community::factory()->create();

        $this->postJson(route('communities.store'))->assertUnauthorized();
        $this->getJson(route('communities.show', $community))->assertUnauthorized();
        $this->postJson(route('communities.join', $community))->assertUnauthorized();
        $this->getJson(route('communities.invitations.index'))->assertUnauthorized();
        $this->postJson(route('communities.direct-invites.store', $community))->assertUnauthorized();
    }

    // -------------------------------------------------------------------------
    // POST /communities — create community
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_create_community(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('communities.store'), [
                'name' => 'Test Community',
                'visibility' => Community::VISIBILITY_PUBLIC,
                'join_mode' => Community::JOIN_OPEN,
                'member_limit' => 500,
            ])
            ->assertCreated()
            ->assertJsonStructure(['success', 'community' => ['id', 'slug']]);

        $this->assertDatabaseHas('communities', ['name' => 'Test Community']);
    }

    public function test_create_community_rejects_invalid_member_limit(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('communities.store'), [
                'name' => 'Test',
                'visibility' => Community::VISIBILITY_PUBLIC,
                'join_mode' => Community::JOIN_OPEN,
                'member_limit' => 999,
            ])
            ->assertUnprocessable();
    }

    public function test_create_community_rejects_duplicate_slug(): void
    {
        $user = User::factory()->create();
        Community::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($user)
            ->postJson(route('communities.store'), [
                'name' => 'Test',
                'slug' => 'taken-slug',
                'visibility' => Community::VISIBILITY_PUBLIC,
                'join_mode' => Community::JOIN_OPEN,
                'member_limit' => 500,
            ])
            ->assertUnprocessable();
    }

    // -------------------------------------------------------------------------
    // GET /communities/{community} — show community
    // -------------------------------------------------------------------------

    public function test_authenticated_user_can_view_public_community(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['visibility' => Community::VISIBILITY_PUBLIC]);

        $this->actingAs($user)
            ->getJson(route('communities.show', $community))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_non_member_cannot_view_private_community(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['visibility' => Community::VISIBILITY_PRIVATE]);

        $this->actingAs($user)
            ->getJson(route('communities.show', $community))
            ->assertNotFound();
    }

    public function test_non_member_cannot_view_hidden_community(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['visibility' => Community::VISIBILITY_HIDDEN]);

        $this->actingAs($user)
            ->getJson(route('communities.show', $community))
            ->assertNotFound();
    }

    public function test_active_member_can_view_private_community(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['visibility' => Community::VISIBILITY_PRIVATE]);
        CommunityMember::factory()->for($community)->for($user)->create();

        $this->actingAs($user)
            ->getJson(route('communities.show', $community))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_active_member_can_view_hidden_community(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['visibility' => Community::VISIBILITY_HIDDEN]);
        CommunityMember::factory()->for($community)->for($user)->create();

        $this->actingAs($user)
            ->getJson(route('communities.show', $community))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    // -------------------------------------------------------------------------
    // POST /communities/{community}/invites — generate invite
    // -------------------------------------------------------------------------

    public function test_moderator_can_generate_invite(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['invite_policy' => Community::INVITE_POLICY_MODERATORS_ONLY]);
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MODERATOR]);

        $this->actingAs($user)
            ->postJson(route('communities.invites.store', $community))
            ->assertCreated()
            ->assertJsonStructure(['success', 'invite' => ['id', 'code']]);
    }

    public function test_regular_member_cannot_generate_invite_in_moderators_only_community(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['invite_policy' => Community::INVITE_POLICY_MODERATORS_ONLY]);
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MEMBER]);

        $this->actingAs($user)
            ->postJson(route('communities.invites.store', $community))
            ->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // Direct community invitations
    // -------------------------------------------------------------------------

    public function test_send_direct_invite_route_works_for_allowed_friend(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();
        $community = Community::factory()->create(['invite_policy' => Community::INVITE_POLICY_ALL_MEMBERS]);
        CommunityMember::factory()->for($community)->for($inviter)->create(['status' => CommunityMember::STATUS_ACTIVE]);
        $this->befriend($inviter, $invitee);

        $this->actingAs($inviter)
            ->postJson(route('communities.direct-invites.store', $community), [
                'invitee_id' => $invitee->id,
                'message' => 'Join design',
            ])
            ->assertCreated()
            ->assertJsonStructure(['success', 'invite' => ['id', 'status']]);

        $this->assertDatabaseHas('community_direct_invites', [
            'community_id' => $community->id,
            'inviter_id' => $inviter->id,
            'invitee_id' => $invitee->id,
            'status' => CommunityDirectInvite::STATUS_PENDING,
        ]);
    }

    public function test_send_direct_invite_rejects_non_friend(): void
    {
        $inviter = User::factory()->create();
        $invitee = User::factory()->create();
        $community = Community::factory()->create(['invite_policy' => Community::INVITE_POLICY_ALL_MEMBERS]);
        CommunityMember::factory()->for($community)->for($inviter)->create(['status' => CommunityMember::STATUS_ACTIVE]);

        $this->actingAs($inviter)
            ->postJson(route('communities.direct-invites.store', $community), ['invitee_id' => $invitee->id])
            ->assertStatus(422);
    }

    public function test_pending_invitations_endpoint_returns_safe_invite(): void
    {
        $inviter = User::factory()->create(['login' => 'mila', 'pseudonym' => 'Mila']);
        $invitee = User::factory()->create();
        $community = Community::factory()->create([
            'name' => 'design · skr',
            'visibility' => Community::VISIBILITY_PRIVATE,
        ]);
        $invite = CommunityDirectInvite::factory()->pending()->for($community)->create([
            'inviter_id' => $inviter->id,
            'invitee_id' => $invitee->id,
            'message' => 'private message',
        ]);

        $this->actingAs($invitee)
            ->getJson(route('communities.invitations.index'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('invitations.0.id', $invite->id)
            ->assertJsonPath('invitations.0.inviter.login', 'mila')
            ->assertJsonPath('invitations.0.inviter.display_name', 'Mila')
            ->assertJsonPath('invitations.0.community.name', 'design · skr')
            ->assertJsonPath('invitations.0.community.visibility', Community::VISIBILITY_PRIVATE)
            ->assertJsonMissingPath('invitations.0.message')
            ->assertJsonMissingPath('invitations.0.audit_payload')
            ->assertJsonMissingPath('invitations.0.member_list');
    }

    public function test_accept_direct_invite_route_works(): void
    {
        $invitee = User::factory()->create();
        $invite = CommunityDirectInvite::factory()->pending()->create(['invitee_id' => $invitee->id]);

        $this->actingAs($invitee)
            ->postJson(route('communities.direct-invites.accept', $invite))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('member.status', CommunityMember::STATUS_ACTIVE);

        $this->assertEquals(CommunityDirectInvite::STATUS_ACCEPTED, $invite->fresh()->status);
    }

    public function test_decline_direct_invite_route_works(): void
    {
        $invitee = User::factory()->create();
        $invite = CommunityDirectInvite::factory()->pending()->create(['invitee_id' => $invitee->id]);

        $this->actingAs($invitee)
            ->postJson(route('communities.direct-invites.decline', $invite))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(CommunityDirectInvite::STATUS_DECLINED, $invite->fresh()->status);
    }

    public function test_cancel_direct_invite_route_works(): void
    {
        $inviter = User::factory()->create();
        $invite = CommunityDirectInvite::factory()->pending()->create(['inviter_id' => $inviter->id]);

        $this->actingAs($inviter)
            ->postJson(route('communities.direct-invites.cancel', $invite))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(CommunityDirectInvite::STATUS_CANCELLED, $invite->fresh()->status);
    }

    // -------------------------------------------------------------------------
    // POST /communities/join-by-invite — join by invite code
    // -------------------------------------------------------------------------

    public function test_user_can_join_by_invite(): void
    {
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $community = Community::factory()->create(['join_mode' => Community::JOIN_INVITE_ONLY]);
        CommunityMember::factory()->for($community)->for($owner)->create(['role' => CommunityMember::ROLE_OWNER]);
        $invite = CommunityInvite::factory()->for($community)->for($owner, 'creator')->create();

        $this->actingAs($user)
            ->postJson(route('communities.join-by-invite'), ['code' => $invite->code])
            ->assertCreated()
            ->assertJsonStructure(['success', 'member' => ['id', 'status']]);
    }

    public function test_join_by_invite_requires_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('communities.join-by-invite'), [])
            ->assertUnprocessable();
    }

    // -------------------------------------------------------------------------
    // POST /communities/{community}/join — join public community
    // -------------------------------------------------------------------------

    public function test_user_can_join_public_community(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['join_mode' => Community::JOIN_OPEN]);

        $this->actingAs($user)
            ->postJson(route('communities.join', $community))
            ->assertCreated()
            ->assertJsonStructure(['success', 'member' => ['id', 'status']]);
    }

    // -------------------------------------------------------------------------
    // POST /communities/{community}/join-requests — request to join
    // -------------------------------------------------------------------------

    public function test_user_can_request_to_join(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['join_mode' => Community::JOIN_REQUEST]);

        $this->actingAs($user)
            ->postJson(route('communities.join-requests.store', $community), ['message' => 'Please let me in'])
            ->assertCreated()
            ->assertJsonStructure(['success', 'join_request' => ['id']]);
    }

    // -------------------------------------------------------------------------
    // POST /communities/join-requests/{joinRequest}/approve
    // -------------------------------------------------------------------------

    public function test_moderator_can_approve_join_request(): void
    {
        $moderator = User::factory()->create();
        $applicant = User::factory()->create();
        $community = Community::factory()->create(['join_mode' => Community::JOIN_REQUEST]);
        CommunityMember::factory()->for($community)->for($moderator)->create(['role' => CommunityMember::ROLE_MODERATOR]);
        $joinRequest = CommunityJoinRequest::factory()->for($community)->for($applicant, 'user')->create(['status' => 'pending']);

        $this->actingAs($moderator)
            ->postJson(route('communities.join-requests.approve', $joinRequest))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_non_moderator_cannot_approve_join_request(): void
    {
        $member = User::factory()->create();
        $applicant = User::factory()->create();
        $community = Community::factory()->create(['join_mode' => Community::JOIN_REQUEST]);
        CommunityMember::factory()->for($community)->for($member)->create(['role' => CommunityMember::ROLE_MEMBER]);
        $joinRequest = CommunityJoinRequest::factory()->for($community)->for($applicant, 'user')->create(['status' => 'pending']);

        $this->actingAs($member)
            ->postJson(route('communities.join-requests.approve', $joinRequest))
            ->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // POST /communities/join-requests/{joinRequest}/reject
    // -------------------------------------------------------------------------

    public function test_moderator_can_reject_join_request(): void
    {
        $moderator = User::factory()->create();
        $applicant = User::factory()->create();
        $community = Community::factory()->create(['join_mode' => Community::JOIN_REQUEST]);
        CommunityMember::factory()->for($community)->for($moderator)->create(['role' => CommunityMember::ROLE_MODERATOR]);
        $joinRequest = CommunityJoinRequest::factory()->for($community)->for($applicant, 'user')->create(['status' => 'pending']);

        $this->actingAs($moderator)
            ->postJson(route('communities.join-requests.reject', $joinRequest))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    // -------------------------------------------------------------------------
    // POST /communities/{community}/topics — create topic
    // -------------------------------------------------------------------------

    public function test_moderator_can_create_topic(): void
    {
        $moderator = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($moderator)->create(['role' => CommunityMember::ROLE_MODERATOR]);

        $this->actingAs($moderator)
            ->postJson(route('communities.topics.store', $community), ['name' => 'New Topic'])
            ->assertCreated()
            ->assertJsonStructure(['success', 'topic' => ['id', 'slug']]);
    }

    public function test_regular_member_cannot_create_topic(): void
    {
        $member = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($member)->create(['role' => CommunityMember::ROLE_MEMBER]);

        $this->actingAs($member)
            ->postJson(route('communities.topics.store', $community), ['name' => 'New Topic'])
            ->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // PATCH /communities/topics/{topic}/archive
    // -------------------------------------------------------------------------

    public function test_moderator_can_archive_topic(): void
    {
        $moderator = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($moderator)->create(['role' => CommunityMember::ROLE_MODERATOR]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false, 'is_system' => false]);

        $this->actingAs($moderator)
            ->patchJson(route('communities.topics.archive', $topic))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('community_topics', ['id' => $topic->id, 'is_archived' => true]);
    }

    // -------------------------------------------------------------------------
    // POST /communities/{community}/topics/{topic}/posts — publish post
    // -------------------------------------------------------------------------

    public function test_active_member_can_publish_encrypted_post(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MEMBER, 'status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);
        $epoch = CommunityKeyEpoch::factory()->for($community)->create();

        $this->actingAs($user)
            ->postJson(route('communities.topics.posts.store', [$community, $topic]), [
                'ciphertext' => base64_encode('encrypted-content'),
                'nonce' => base64_encode('nonce-bytes-here'),
                'epoch_id' => $epoch->id,
            ])
            ->assertCreated()
            ->assertJsonStructure(['success', 'post' => ['id', 'community_seq']]);
    }

    public function test_publish_post_rejects_missing_ciphertext(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);
        $epoch = CommunityKeyEpoch::factory()->for($community)->create();

        $this->actingAs($user)
            ->postJson(route('communities.topics.posts.store', [$community, $topic]), [
                'nonce' => base64_encode('nonce-bytes'),
                'epoch_id' => $epoch->id,
            ])
            ->assertUnprocessable();
    }

    public function test_publish_post_with_body_without_encrypted_payload_works(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MEMBER, 'status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);

        $this->actingAs($user)
            ->postJson(route('communities.topics.posts.store', [$community, $topic]), [
                'body' => 'plaintext community post',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('community_posts', [
            'community_id' => $community->id,
            'topic_id' => $topic->id,
            'user_id' => $user->id,
            'body' => 'plaintext community post',
            'ciphertext' => null,
            'nonce' => null,
            'epoch_id' => null,
        ]);
    }

    public function test_publish_post_with_attachments_and_ttl_works_without_body(): void
    {
        Storage::fake('local');

        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MEMBER, 'status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);
        $document = UploadedFile::fake()->create('keys.pdf', 64, 'application/pdf');
        $image = UploadedFile::fake()->image('cover.jpg');

        $this->actingAs($user)
            ->post(route('communities.topics.posts.store', [$community, $topic]), [
                'body' => null,
                'ttl_seconds' => 86400,
                'attachments' => [$document, $image],
            ])
            ->assertRedirect(route('communities.show', ['community' => $community, 'topic' => $topic->id]));

        $post = CommunityPost::query()->firstOrFail();
        $files = $post->files()->orderBy('position')->get();

        $this->assertCount(2, $files);
        $this->assertSame(['keys.pdf', 'cover.jpg'], $files->pluck('name')->all());
        $this->assertSame([1, 2], $files->pluck('position')->all());
        $this->assertNull($files[0]->thumbnail_path);
        $this->assertNotNull($files[1]->thumbnail_path);
        $this->assertSame(2, $post->refresh()->attachments_count);
        $this->assertSame(86400, $post->ttl_seconds);
        $this->assertNotNull($post->expires_at);
        Storage::disk('local')->assertExists($files[0]->path);
        Storage::disk('local')->assertExists($files[1]->path);
        Storage::disk('local')->assertExists($files[1]->thumbnail_path);
    }

    public function test_community_attachment_route_requires_membership(): void
    {
        Storage::fake('local');

        $member = User::factory()->create();
        $stranger = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($member)->create(['status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create();
        $post = CommunityPost::factory()->for($community)->for($topic, 'topic')->for($member, 'author')->create([
            'body' => 'file post',
            'ciphertext' => null,
            'nonce' => null,
        ]);
        $path = UploadedFile::fake()->create('keys.pdf', 64, 'application/pdf')->store('community-files', 'local');
        $file = CommunityFile::factory()->for($community)->for($post, 'post')->create([
            'uploaded_by' => $member->id,
            'path' => $path,
            'name' => 'keys.pdf',
            'mime' => 'application/pdf',
            'size' => 65536,
            'position' => 1,
        ]);

        $this->actingAs($member)
            ->get("/communities/posts/{$post->id}/attachments/{$file->id}")
            ->assertOk();

        $this->actingAs($stranger)
            ->get("/communities/posts/{$post->id}/attachments/{$file->id}")
            ->assertForbidden();
    }

    public function test_community_post_rejects_more_than_ten_attachments(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MEMBER, 'status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);
        $attachments = collect(range(1, 11))
            ->map(fn (int $index) => UploadedFile::fake()->create("file-{$index}.txt", 1, 'text/plain'))
            ->all();

        $this->actingAs($user)
            ->from(route('communities.show', ['community' => $community, 'topic' => $topic->id]))
            ->post(route('communities.topics.posts.store', [$community, $topic]), [
                'body' => null,
                'attachments' => $attachments,
            ])
            ->assertRedirect(route('communities.show', ['community' => $community, 'topic' => $topic->id]))
            ->assertSessionHasErrors('attachments');

        $this->assertDatabaseCount('community_posts', 0);
    }

    public function test_publish_post_with_poll_creates_community_owned_poll(): void
    {
        $this->assertTrue(Schema::hasColumn('polls', 'community_post_id'));

        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MEMBER, 'status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);

        $this->actingAs($user)
            ->post(route('communities.topics.posts.store', [$community, $topic]), [
                'body' => 'choose one',
                'poll_enabled' => '1',
                'poll_mode' => Poll::MODE_MULTIPLE,
                'poll_max_choices' => 2,
                'poll_closes_in' => '24h',
                'poll_options' => ['alpha', 'beta', ''],
            ])
            ->assertRedirect(route('communities.show', ['community' => $community, 'topic' => $topic->id]));

        $post = CommunityPost::query()->firstOrFail();

        $this->assertDatabaseHas('polls', [
            'community_post_id' => $post->id,
            'feed_post_id' => null,
            'mode' => Poll::MODE_MULTIPLE,
            'max_choices' => 2,
        ]);
        $this->assertDatabaseHas('poll_options', ['text' => 'alpha', 'position' => 1]);
        $this->assertDatabaseHas('poll_options', ['text' => 'beta', 'position' => 2]);
    }

    public function test_community_poll_vote_and_cancel_routes_work(): void
    {
        $this->assertTrue(Route::has('communities.posts.poll.vote'));
        $this->assertTrue(Route::has('communities.posts.poll.vote.cancel'));
        $this->assertTrue(Schema::hasColumn('polls', 'community_post_id'));

        $member = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($member)->create(['status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create();
        $post = CommunityPost::factory()->for($community)->for($topic, 'topic')->for($member, 'author')->create([
            'body' => 'vote post',
            'ciphertext' => null,
            'nonce' => null,
        ]);
        $poll = $post->poll()->create([
            'mode' => Poll::MODE_SINGLE,
            'secret' => str_repeat('a', 64),
        ]);
        $option = $poll->options()->create([
            'text' => 'alpha',
            'position' => 1,
            'votes_count' => 0,
        ]);

        $this->actingAs($member)
            ->postJson(route('communities.posts.poll.vote', $post), [
                'option_ids' => [$option->id],
            ])
            ->assertOk()
            ->assertJsonPath('total_votes', 1)
            ->assertJsonPath('voted_option_ids.0', $option->id);

        $this->actingAs($member)
            ->deleteJson(route('communities.posts.poll.vote.cancel', $post))
            ->assertOk()
            ->assertJsonPath('total_votes', 0)
            ->assertJsonPath('voted_option_ids', []);
    }

    public function test_publish_post_without_body_still_works(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['role' => CommunityMember::ROLE_MEMBER, 'status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);
        $epoch = CommunityKeyEpoch::factory()->for($community)->create();

        $this->actingAs($user)
            ->postJson(route('communities.topics.posts.store', [$community, $topic]), [
                'ciphertext' => base64_encode('encrypted-content'),
                'nonce' => base64_encode('nonce-bytes-here'),
                'epoch_id' => $epoch->id,
            ])
            ->assertCreated();
    }

    public function test_non_member_cannot_publish_post(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        $topic = CommunityTopic::factory()->for($community)->create(['is_archived' => false]);
        $epoch = CommunityKeyEpoch::factory()->for($community)->create();

        $this->actingAs($user)
            ->postJson(route('communities.topics.posts.store', [$community, $topic]), [
                'ciphertext' => base64_encode('encrypted-content'),
                'nonce' => base64_encode('nonce-bytes-here'),
                'epoch_id' => $epoch->id,
            ])
            ->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // POST /communities/members/{member}/keys — deliver keys
    // -------------------------------------------------------------------------

    public function test_moderator_can_deliver_member_keys(): void
    {
        $moderator = User::factory()->create();
        $memberUser = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($moderator)->create(['role' => CommunityMember::ROLE_MODERATOR]);
        $member = CommunityMember::factory()->for($community)->for($memberUser)->pendingKeyDelivery()->create();
        CommunityKeyEpoch::factory()->for($community)->create(['epoch_number' => 1]);
        $deviceKey = UserDeviceKey::factory()->for($memberUser)->create();

        $this->actingAs($moderator)
            ->postJson(route('communities.members.keys.store', $member), [
                'keys' => [
                    ['device_key_id' => $deviceKey->id, 'encrypted_key' => base64_encode('enc-key')],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_regular_member_cannot_deliver_keys(): void
    {
        $actor = User::factory()->create();
        $memberUser = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($actor)->create(['role' => CommunityMember::ROLE_MEMBER]);
        $member = CommunityMember::factory()->for($community)->for($memberUser)->pendingKeyDelivery()->create();
        CommunityKeyEpoch::factory()->for($community)->create();
        $deviceKey = UserDeviceKey::factory()->for($memberUser)->create();

        $this->actingAs($actor)
            ->postJson(route('communities.members.keys.store', $member), [
                'keys' => [
                    ['device_key_id' => $deviceKey->id, 'encrypted_key' => base64_encode('enc-key')],
                ],
            ])
            ->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // POST /communities/topics/{topic}/mark-read
    // -------------------------------------------------------------------------

    public function test_mark_topic_read_stores_state(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        CommunityMember::factory()->for($community)->for($user)->create(['status' => CommunityMember::STATUS_ACTIVE]);
        $topic = CommunityTopic::factory()->for($community)->create(['post_count' => 5]);

        $this->actingAs($user)
            ->postJson(route('communities.topics.mark-read', $topic), ['topic_seq' => 5])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_mark_topic_read_requires_topic_seq(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();
        $topic = CommunityTopic::factory()->for($community)->create();

        $this->actingAs($user)
            ->postJson(route('communities.topics.mark-read', $topic), [])
            ->assertUnprocessable();
    }

    // -------------------------------------------------------------------------
    // POST /communities/{community}/mark-read
    // -------------------------------------------------------------------------

    public function test_mark_community_read_stores_state(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create(['post_count' => 10]);
        CommunityMember::factory()->for($community)->for($user)->create(['status' => CommunityMember::STATUS_ACTIVE]);

        $this->actingAs($user)
            ->postJson(route('communities.mark-read', $community), ['community_seq' => 10])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_mark_community_read_requires_community_seq(): void
    {
        $user = User::factory()->create();
        $community = Community::factory()->create();

        $this->actingAs($user)
            ->postJson(route('communities.mark-read', $community), [])
            ->assertUnprocessable();
    }

    private function befriend(User $first, User $second): void
    {
        Friend::create(['user_id' => $first->id, 'friend_id' => $second->id]);
        Friend::create(['user_id' => $second->id, 'friend_id' => $first->id]);
    }
}
