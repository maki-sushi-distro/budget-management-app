<?php

namespace App\Http\Requests\Budgets;

use Illuminate\Foundation\Http\FormRequest;

class ShowBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['month' => $this->route('month')]);
    }

    public function rules(): array
    {
        return ['month' => ['required', 'date_format:Y-m']];
    }
}
