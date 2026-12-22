<?php

namespace App\Http\Requests\Api\V1\Item;

use App\Enums\ItemStatus;
use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('item');

        return $item !== null && ($this->user()?->can('update', $item) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'code' => ['nullable', 'string', 'max:64', Rule::unique('items', 'code')->ignore($item)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::enum(ItemStatus::class)],
            'quantity' => ['sometimes', 'integer', 'min:0'],
            'min_stock' => ['sometimes', 'integer', 'min:0'],
            'unit' => ['sometimes', 'string', 'max:32'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'metadata' => ['nullable', 'array'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['required', 'integer', Rule::exists('media', 'id')],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['media_ids', 'media_ids.*'])) {
                    return;
                }

                $mediaIds = $this->input('media_ids');
                $user = $this->user();
                if (! is_array($mediaIds) || $mediaIds === [] || $user === null || $user->isAdmin()) {
                    return;
                }

                $unauthorized = Media::query()
                    ->whereIn('id', $mediaIds)
                    ->where('user_id', '!=', $user->id)
                    ->exists();

                if ($unauthorized) {
                    $validator->errors()->add('media_ids', 'Anda tidak memiliki izin untuk melampirkan media milik pengguna lain.');
                }
            },
        ];
    }
}
