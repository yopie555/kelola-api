<?php

namespace App\Http\Requests\Api\V1\Sync;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncPullRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'updated_after' => ['nullable', 'date'],
            'types' => ['nullable', 'array'],
            'types.*' => ['string', Rule::in(['items', 'categories'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }
}
