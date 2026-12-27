<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\UpdateCommunitySettingsRequest;
use App\Models\Community;
use App\Services\Community\CommunityPolicyService;
use App\Services\Community\CommunitySettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class CommunitySettingsController extends Controller
{
    public function __construct(
        private readonly CommunitySettingsService $settings,
        private readonly CommunityPolicyService $policy,
    ) {}

    public function update(UpdateCommunitySettingsRequest $request, Community $community): JsonResponse|RedirectResponse
    {
        $user = Auth::user();

        if (! $this->policy->canManageSettings($user, $community)) {
            abort(403);
        }

        $updated = $this->settings->update(
            $user,
            $community,
            $request->safe()->except('avatar'),
            $request->file('avatar'),
        );

        if (! $request->expectsJson()) {
            return redirect()->route('communities.show', $updated)
                ->with('community_status', 'Настройки сообщества обновлены.');
        }

        return response()->json([
            'success' => true,
            'community' => [
                'id' => $updated->id,
                'description' => $updated->description,
                'avatar_path' => $updated->avatar_path,
                'invite_policy' => $updated->invite_policy,
                'visibility' => $updated->visibility,
                'default_post_ttl_seconds' => $updated->default_post_ttl_seconds,
                'member_limit' => $updated->member_limit,
            ],
        ]);
    }
}
