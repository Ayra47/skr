<?php

namespace App\Http\Controllers\Community;

use App\Http\Controllers\Controller;
use App\Models\Community;
use App\Models\CommunityMember;
use App\Services\Community\CommunityMemberManagementService;
use App\Services\Community\CommunityPolicyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommunityMemberRoleController extends Controller
{
    public function __construct(
        private readonly CommunityMemberManagementService $members,
        private readonly CommunityPolicyService $policy,
    ) {}

    public function promote(Request $request, Community $community, CommunityMember $member): JsonResponse|RedirectResponse
    {
        $this->ensureMemberBelongsToCommunity($community, $member);

        if (! $this->policy->canPromoteToAdmin(Auth::user(), $member)) {
            abort(403);
        }

        $updated = $this->members->promoteToAdmin(Auth::user(), $member);

        return $this->respond($request, $community, $updated, 'Участник назначен администратором.');
    }

    public function demote(Request $request, Community $community, CommunityMember $member): JsonResponse|RedirectResponse
    {
        $this->ensureMemberBelongsToCommunity($community, $member);

        if (! $this->policy->canDemoteAdmin(Auth::user(), $member)) {
            abort(403);
        }

        $updated = $this->members->demoteAdmin(Auth::user(), $member);

        return $this->respond($request, $community, $updated, 'Администратор переведён в участники.');
    }

    private function ensureMemberBelongsToCommunity(Community $community, CommunityMember $member): void
    {
        if ($member->community_id !== $community->id) {
            abort(404);
        }
    }

    private function respond(
        Request $request,
        Community $community,
        CommunityMember $member,
        string $status,
    ): JsonResponse|RedirectResponse {
        if (! $request->expectsJson()) {
            return redirect()->route('communities.show', $community)
                ->with('community_status', $status);
        }

        return response()->json([
            'success' => true,
            'member' => [
                'id' => $member->id,
                'role' => $member->role,
                'status' => $member->status,
            ],
        ]);
    }
}
