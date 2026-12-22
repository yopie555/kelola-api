<?php

namespace App\Http\Requests\Api\V1\Media;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMediaRequest extends FormRequest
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
        $allowedMimes = implode(',', config('media.allowed_mimes', ['jpg', 'jpeg', 'png', 'pdf']));
        $maxSizeKb = (int) config('media.max_size_kb', 10240);
        $allowedTypes = array_keys(config('media.mediable_map', []));

        return [
            'file' => ['required', 'file', 'mimes:'.$allowedMimes, 'max:'.$maxSizeKb],
            'mediable_type' => ['nullable', 'string', Rule::in($allowedTypes)],
            'mediable_id' => ['nullable', 'integer', 'required_with:mediable_type'],
            'collection' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['mediable_type', 'mediable_id'])) {
                    return;
                }

                $typeKey = $this->input('mediable_type');
                $mediableId = $this->input('mediable_id');

                if ($typeKey === null || $mediableId === null) {
                    return;
                }

                $map = config('media.mediable_map', []);
                $modelClass = $map[$typeKey] ?? null;

                if ($modelClass === null) {
                    return;
                }

                $model = $modelClass::find($mediableId);

                if ($model === null) {
                    $validator->errors()->add('mediable_id', 'Resource target tidak ditemukan.');

                    return;
                }

                $user = $this->user();
                if ($user === null) {
                    return;
                }

                if ($model instanceof Item && ! $user->can('update', $model)) {
                    $validator->errors()->add('mediable_id', 'Anda tidak memiliki akses untuk melampirkan media ke item ini.');
                }

                if ($model instanceof User && ! $user->isAdmin() && $model->id !== $user->id) {
                    $validator->errors()->add('mediable_id', 'Anda tidak memiliki akses untuk melampirkan media ke pengguna ini.');
                }
            },
        ];
    }
}
