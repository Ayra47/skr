<?php

namespace App\Services\Community;

use App\Models\Community;
use App\Models\CommunityAuditLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use Throwable;

final class CommunitySettingsService
{
    private const EDITABLE_FIELDS = [
        'description',
        'invite_policy',
        'visibility',
        'default_post_ttl_seconds',
        'member_limit',
    ];

    public function __construct(
        private readonly CommunityPolicyService $policy,
        private readonly CommunityAuditService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $actor, Community $community, array $data, ?UploadedFile $avatar = null): Community
    {
        if (! $this->policy->canManageSettings($actor, $community)) {
            throw new InvalidArgumentException('Actor is not allowed to manage this community.');
        }

        $updates = $this->normalizeUpdates(Arr::only($data, self::EDITABLE_FIELDS));
        $newAvatarPath = null;
        $oldAvatarPath = $community->avatar_path;

        if ($avatar !== null) {
            $newAvatarPath = $this->storeAvatar($avatar);
            $updates['avatar_path'] = $newAvatarPath;
        }

        try {
            $updated = DB::transaction(function () use ($actor, $community, $updates): Community {
                $locked = Community::whereKey($community->id)->lockForUpdate()->firstOrFail();
                $changedFields = [];

                foreach ($updates as $field => $value) {
                    if ($locked->getAttribute($field) !== $value) {
                        $changedFields[] = $field;
                    }
                }

                if ($changedFields === []) {
                    return $locked;
                }

                $locked->update($updates);

                $this->audit->log(
                    $locked,
                    $actor,
                    CommunityAuditLog::ACTION_SETTINGS_UPDATED,
                    ['fields' => $changedFields],
                );

                return $locked->fresh();
            });
        } catch (Throwable $exception) {
            if ($newAvatarPath !== null) {
                Storage::disk('public')->delete($newAvatarPath);
            }

            throw $exception;
        }

        if ($newAvatarPath !== null && $oldAvatarPath !== null && $oldAvatarPath !== $newAvatarPath) {
            Storage::disk('public')->delete($oldAvatarPath);
        }

        return $updated;
    }

    private function storeAvatar(UploadedFile $avatar): string
    {
        $filename = 'community_avatars/'.Str::uuid().'.webp';
        $encoded = (new ImageManager(new GdDriver))
            ->decode($avatar->getRealPath())
            ->cover(360, 360)
            ->encode(new WebpEncoder(80));

        Storage::disk('public')->put($filename, (string) $encoded);

        return $filename;
    }

    /**
     * @param  array<string, mixed>  $updates
     * @return array<string, mixed>
     */
    private function normalizeUpdates(array $updates): array
    {
        foreach (['default_post_ttl_seconds', 'member_limit'] as $field) {
            if (! array_key_exists($field, $updates)) {
                continue;
            }

            if ($updates[$field] === '' || $updates[$field] === null) {
                $updates[$field] = null;

                continue;
            }

            $updates[$field] = (int) $updates[$field];
        }

        return $updates;
    }
}
