<?php

namespace App\Http\Requests\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class WeeklySummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['week_start' => ['required', 'date_format:Y-m-d']];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if (array_diff(array_keys($this->all()), ['week_start']) !== []) {
                $validator->errors()->add('request', 'unknown_fields');
            }
            $date = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('week_start'), 'Asia/Manila');
            if ($date !== false && $date->dayOfWeek !== 0) {
                $validator->errors()->add('week_start', 'week_must_start_sunday');
            }
        }];
    }
}
