<?php

namespace App\Http\Requests\Api\V1\Notification;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendAdminNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'data' => ['nullable', 'array'],
            'user_ids' => ['nullable', 'array', 'min:1', 'required_without_all:broadcast,role'],
            'user_ids.*' => ['required', 'integer', Rule::exists('users', 'id')],
            'role' => ['nullable', 'string', Rule::exists('roles', 'name')],
            'broadcast' => ['sometimes', 'boolean'],
        ];
    }
}
