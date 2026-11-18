<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Budgets\ShowBudgetRequest;
use App\Http\Requests\Budgets\UpsertBudgetRequest;
use App\Http\Resources\BudgetResource;
use App\Services\Budgets\BudgetService;
use Illuminate\Http\JsonResponse;

class BudgetController extends Controller
{
    public function show(ShowBudgetRequest $request, string $month, BudgetService $budgets): BudgetResource
    {
        $budget = $budgets->find($request->user(), $month);

        abort_if($budget === null, 404, 'budget_not_configured');

        return BudgetResource::make($budget->load('allocations'));
    }

    public function update(UpsertBudgetRequest $request, string $month, BudgetService $budgets): JsonResponse
    {
        return BudgetResource::make(
            $budgets->upsert($request->user(), $month, $request->validated()),
        )->response()->setStatusCode(200);
    }
}
