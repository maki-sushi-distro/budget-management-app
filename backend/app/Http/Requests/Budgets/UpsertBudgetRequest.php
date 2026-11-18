<?php

namespace App\Http\Requests\Budgets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpsertBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $money = ['required', 'string', 'regex:/^(0|[1-9]\d{0,9})\.\d{2}$/D'];

        return [
            'allowance' => $money,
            'daily_meal_amount' => $money,
            'meal_weekdays' => ['required', 'array', 'min:1'],
            'meal_weekdays.*' => ['required', 'integer', 'between:0,6', 'distinct:strict'],
            'allocations' => ['required', 'array'],
            'allocations.*' => ['required', 'array:category_id,amount'],
            'allocations.*.category_id' => ['required', 'uuid', 'distinct:strict'],
            'allocations.*.amount' => $money,
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), [
                'allowance', 'daily_meal_amount', 'meal_weekdays', 'allocations',
            ]) !== []) {
                $validator->errors()->add('request', 'unknown_fields');
            }
        }];
    }
}
