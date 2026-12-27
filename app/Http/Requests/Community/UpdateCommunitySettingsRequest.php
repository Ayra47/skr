<?php

namespace App\Http\Requests\Community;

use App\Models\Community;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UpdateCommunitySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'avatar' => ['nullable', File::image()->types(['jpeg', 'jpg', 'png', 'gif', 'webp'])->max('5mb')],
            'description' => ['nullable', 'string', 'max:2000'],
            'invite_policy' => ['nullable', Rule::in([Community::INVITE_POLICY_ALL_MEMBERS, Community::INVITE_POLICY_MODERATORS_ONLY])],
            'visibility' => ['nullable', Rule::in([Community::VISIBILITY_PUBLIC, Community::VISIBILITY_PRIVATE, Community::VISIBILITY_HIDDEN])],
            'default_post_ttl_seconds' => ['nullable', 'integer', Rule::in(Community::ALLOWED_TTL_SECONDS)],
            'member_limit' => ['nullable', 'integer', Rule::in(Community::ALLOWED_MEMBER_LIMITS)],
        ];
    }
}
