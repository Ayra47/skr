<?php

namespace App\Http\Requests\Community;

use App\Models\CommunityPost;
use App\Models\Poll;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class PublishCommunityPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('body') && is_string($this->input('body'))) {
            $this->merge(['body' => trim($this->input('body'))]);
        }

        if ($this->has('poll_options') && is_array($this->input('poll_options'))) {
            $this->merge([
                'poll_options' => array_map(
                    fn ($option) => is_string($option) ? trim($option) : $option,
                    $this->input('poll_options')
                ),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:5000', 'required_without_all:ciphertext,attachments'],
            'ciphertext' => ['nullable', 'string', 'required_with:nonce', 'required_without_all:body,attachments'],
            'nonce' => ['nullable', 'string', 'required_with:ciphertext', 'required_without_all:body,attachments'],
            'epoch_id' => ['nullable', 'uuid', 'exists:community_key_epochs,id'],
            'ttl_seconds' => ['nullable', 'integer', 'min:1'],
            'client_idempotency_key' => ['nullable', 'string', 'max:100'],
            'visibility' => ['nullable', Rule::in([CommunityPost::VISIBILITY_PUBLIC, CommunityPost::VISIBILITY_MEMBERS_ONLY, CommunityPost::VISIBILITY_PRIVATE])],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => [
                'nullable',
                'extensions:jpg,jpeg,png,gif,webp,mp4,webm,mov,pdf,txt,md,zip',
                File::types(['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov', 'pdf', 'txt', 'md', 'zip'])
                    ->max(500 * 1024),
            ],
            'poll_enabled' => ['nullable', 'boolean'],
            'poll_mode' => [Rule::requiredIf(fn (): bool => $this->boolean('poll_enabled')), Rule::in([Poll::MODE_SINGLE, Poll::MODE_MULTIPLE])],
            'poll_max_choices' => ['nullable', 'integer', 'min:2', 'max:10'],
            'poll_closes_in' => [Rule::requiredIf(fn (): bool => $this->boolean('poll_enabled')), Rule::in(['12h', '24h', '7d', 'custom', 'never'])],
            'poll_closes_at' => ['required_if:poll_closes_in,custom', 'nullable', 'date', 'after:now'],
            'poll_options' => [Rule::requiredIf(fn (): bool => $this->boolean('poll_enabled')), 'array', 'min:2', 'max:10'],
            'poll_options.*' => ['nullable', 'string', 'max:100'],
        ];
    }
}
