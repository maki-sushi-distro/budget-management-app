<?php

namespace App\Http\Requests\Expenses;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ListExpensesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $month = CarbonImmutable::now('Asia/Manila')->format('Y-m');
        $this->merge([
            'month_from' => $this->input('month_from', $month),
            'month_to' => $this->input('month_to', $month),
        ]);
    }

    public function rules(): array
    {
        return [
            'month_from' => ['required', 'date_format:Y-m'],
            'month_to' => ['required', 'date_format:Y-m'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d'],
            'category_id' => ['sometimes', 'uuid'],
            'description' => ['sometimes', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $allowed = ['month_from', 'month_to', 'date_from', 'date_to', 'category_id', 'description', 'page', 'per_page'];
            if (array_diff(array_keys($this->all()), $allowed) !== []) {
                $validator->errors()->add('request', 'unknown_fields');
            }
            $from = CarbonImmutable::createFromFormat('!Y-m', (string) $this->input('month_from'), 'Asia/Manila');
            $to = CarbonImmutable::createFromFormat('!Y-m', (string) $this->input('month_to'), 'Asia/Manila');
            if ($from !== false && $to !== false && ($to->isBefore($from) || $from->diffInMonths($to) > 23)) {
                $validator->errors()->add('month_to', 'month_range_must_be_bounded_to_24_months');
            }
        }];
    }
}
