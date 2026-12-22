<?php

namespace App\Http\Requests\Api\V1\Sync;

use App\Enums\ItemStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncPushRequest extends FormRequest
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
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.client_id' => ['nullable', 'string', 'max:128'],
            'items.*.action' => ['required', 'string', Rule::in(['create', 'update', 'delete'])],
            'items.*.id' => ['nullable', 'integer', 'required_if:items.*.action,update', 'required_if:items.*.action,delete'],
            'items.*.client_updated_at' => ['nullable', 'date'],
            'items.*.payload' => ['nullable', 'array', 'required_if:items.*.action,create', 'required_if:items.*.action,update'],
            'items.*.payload.category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'items.*.payload.code' => ['nullable', 'string', 'max:64'],
            'items.*.payload.name' => ['nullable', 'string', 'max:255', 'required_if:items.*.action,create'],
            'items.*.payload.description' => ['nullable', 'string', 'max:5000'],
            'items.*.payload.status' => ['nullable', Rule::enum(ItemStatus::class)],
            'items.*.payload.quantity' => ['nullable', 'integer', 'min:0'],
            'items.*.payload.min_stock' => ['nullable', 'integer', 'min:0'],
            'items.*.payload.unit' => ['nullable', 'string', 'max:32'],
            'items.*.payload.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.payload.metadata' => ['nullable', 'array'],
        ];
    }
}
