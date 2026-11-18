<?php

namespace App\Http\Resources;

use App\Services\Budgets\BudgetService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BudgetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return app(BudgetService::class)->summary($request->user(), $this->resource);
    }
}
