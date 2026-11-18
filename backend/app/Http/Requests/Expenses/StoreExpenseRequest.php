<?php

namespace App\Http\Requests\Expenses;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'uuid'],
            'amount' => ['required', 'string', 'regex:/^(0|[1-9]\d{0,9})\.\d{2}$/D'],
            'spent_on' => ['required', 'date_format:Y-m-d'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), ['category_id', 'amount', 'spent_on', 'description']) !== []) {
                $validator->errors()->add('request', 'unknown_fields');
            }
            $date = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('spent_on'), 'Asia/Manila');
            if ($date !== false && $date->isAfter(CarbonImmutable::now('Asia/Manila')->startOfDay())) {
                $validator->errors()->add('spent_on', 'future_date_not_allowed');
            }
        }];
    }
}
