<?php

namespace App\Http\Requests\Categories;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class MergeCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['target_category_id' => ['required', 'uuid', 'different:category']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), ['target_category_id']) !== []) {
                $validator->errors()->add('request', 'unknown_fields');
            }
        }];
    }
}
