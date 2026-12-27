<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\PublishCommunityPostRequest;
use App\Models\Community;
use App\Models\CommunityFile;
use App\Models\CommunityPost;
use App\Models\CommunityTopic;
use App\Models\Poll;
use App\Services\Community\CommunityPolicyService;
use App\Services\Community\CommunityPostService;
use App\Services\FeedAttachmentThumbnail;
use App\Services\PollVotingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommunityPostController extends Controller
{
    public function __construct(
        private readonly CommunityPostService $posts,
        private readonly CommunityPolicyService $policy,
        private readonly PollVotingService $votingService,
    ) {}

    public function store(PublishCommunityPostRequest $request, Community $community, CommunityTopic $topic): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $attachments = $request->file('attachments', []);
        $attachments = is_array($attachments) ? array_values($attachments) : [$attachments];

        $postPayload = $validated;
        unset(
            $postPayload['attachments'],
            $postPayload['poll_enabled'],
            $postPayload['poll_mode'],
            $postPayload['poll_max_choices'],
            $postPayload['poll_closes_in'],
            $postPayload['poll_closes_at'],
            $postPayload['poll_options'],
        );

        if ($attachments !== []) {
            $postPayload['has_attachments'] = true;
        }

        $post = DB::transaction(function () use ($request, $community, $topic, $postPayload, $attachments): CommunityPost {
            $post = $this->posts->publishEncryptedPost(
                Auth::user(),
                $community,
                $topic,
                $postPayload,
            );

            $this->storeAttachments($post, $attachments);
            $this->storePoll($request, $post);

            return $post;
        });

        if (! $request->expectsJson()) {
            return redirect()->route('communities.show', ['community' => $community, 'topic' => $topic->id])
                ->with('community_status', 'Пост опубликован.');
        }

        return response()->json(['success' => true, 'post' => ['id' => $post->id, 'community_seq' => $post->community_seq]], 201);
    }

    public function attachment(Request $request, CommunityPost $post, CommunityFile $file): StreamedResponse
    {
        abort_unless($file->post_id === $post->id && $file->community_id === $post->community_id, 404);
        abort_unless($this->canViewPost($request, $post), 403);
        abort_unless($file->existsOnDisk(), 404);

        if (
            $request->boolean('thumbnail')
            && $file->isImage()
            && filled($file->thumbnail_path)
            && Storage::disk('local')->exists($file->thumbnail_path)
        ) {
            return Storage::disk('local')->response($file->thumbnail_path, $file->downloadName());
        }

        if ($file->isImage() || $file->isVideo()) {
            return Storage::disk('local')->response($file->path, $file->downloadName());
        }

        return Storage::disk('local')->download($file->path, $file->downloadName());
    }

    public function votePoll(Request $request, CommunityPost $post): JsonResponse
    {
        abort_unless($this->canViewPost($request, $post), 403);

        $data = $request->validate([
            'option_ids' => ['required', 'array', 'min:1'],
            'option_ids.*' => ['integer'],
        ]);

        $poll = $post->poll;

        if ($poll === null) {
            return response()->json(['error' => 'no_poll'], 404);
        }

        $poll->load('options');

        $result = $this->votingService->vote($poll, $request->user()->id, $data['option_ids']);

        if (isset($result['error'])) {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }

    public function cancelPollVote(Request $request, CommunityPost $post): JsonResponse
    {
        abort_unless($this->canViewPost($request, $post), 403);

        $poll = $post->poll;

        if ($poll === null) {
            return response()->json(['error' => 'no_poll'], 404);
        }

        $poll->load('options');

        return response()->json($this->votingService->cancelAll($poll, $request->user()->id));
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    private function storeAttachments(CommunityPost $post, array $attachments): void
    {
        if ($attachments === []) {
            return;
        }

        $thumbnailer = app(FeedAttachmentThumbnail::class);
        $fileRows = collect($attachments)
            ->map(function ($attachment, int $position) use ($post, $thumbnailer): array {
                $name = $this->attachmentName($attachment->getClientOriginalName());
                $mime = $attachment->getMimeType();
                $size = $attachment->getSize();
                $thumbnailPath = $thumbnailer->store($attachment);

                return [
                    'community_id' => $post->community_id,
                    'post_id' => $post->id,
                    'uploaded_by' => $post->user_id,
                    'path' => $attachment->store('community-files', 'local'),
                    'thumbnail_path' => $thumbnailPath,
                    'name' => $name,
                    'mime' => $mime,
                    'size' => $size,
                    'position' => $position + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })
            ->all();

        CommunityFile::query()->insert($fileRows);

        $post->forceFill(['attachments_count' => count($fileRows)])->save();
    }

    private function storePoll(Request $request, CommunityPost $post): void
    {
        if (! $request->boolean('poll_enabled')) {
            return;
        }

        $options = array_values(array_filter(
            array_map('trim', $request->input('poll_options', [])),
            'strlen'
        ));

        if (count($options) < 2) {
            return;
        }

        $mode = $request->input('poll_mode', Poll::MODE_SINGLE);
        $closesIn = $request->input('poll_closes_in', 'never');
        $closesAt = match ($closesIn) {
            '12h' => now()->addHours(12),
            '24h' => now()->addDay(),
            '7d' => now()->addDays(7),
            'custom' => filled($request->input('poll_closes_at')) ? Carbon::parse($request->input('poll_closes_at')) : null,
            default => null,
        };

        $poll = $post->poll()->create([
            'mode' => $mode,
            'max_choices' => $mode === Poll::MODE_MULTIPLE ? $request->integer('poll_max_choices') ?: null : null,
            'closes_at' => $closesAt,
            'secret' => bin2hex(random_bytes(32)),
        ]);

        $poll->options()->insert(array_map(fn (string $text, int $position): array => [
            'poll_id' => $poll->id,
            'text' => $text,
            'position' => $position + 1,
            'votes_count' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $options, array_keys($options)));
    }

    private function canViewPost(Request $request, CommunityPost $post): bool
    {
        $community = $post->relationLoaded('community') ? $post->community : $post->community()->first();

        if ($community === null || $post->trashed() || $post->isExpired() || $post->moderation_status !== CommunityPost::MODERATION_VISIBLE) {
            return false;
        }

        if ($community->visibility === Community::VISIBILITY_PUBLIC && $post->visibility === CommunityPost::VISIBILITY_PUBLIC) {
            return true;
        }

        return $this->policy->isActiveMember($request->user(), $community);
    }

    private function attachmentName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\pL\pN ._\-]/u', '_', $name) ?: 'attachment';

        return Str::limit($name, 120, '');
    }
}
