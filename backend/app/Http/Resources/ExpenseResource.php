<?php

namespace App\Http\Resources;

use App\Domain\Money;
use App\Services\Expenses\ExpenseService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fields = app(ExpenseService::class)->decrypt($request->user(), $this->resource);

        return [
            'id' => $this->resource->id,
            'category_id' => $this->resource->category_id,
            'amount' => Money::format($fields['amount']),
            'spent_on' => $fields['spent_on'],
            'description' => $fields['description'],
            'created_at' => $fields['created_at'],
            'updated_at' => $fields['updated_at'],
        ];
    }
}
