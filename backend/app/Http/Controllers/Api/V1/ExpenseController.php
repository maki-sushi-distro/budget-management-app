<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expenses\ListExpensesRequest;
use App\Http\Requests\Expenses\StoreExpenseRequest;
use App\Http\Requests\Expenses\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Services\Expenses\ExpenseService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ExpenseController extends Controller
{
    public function index(ListExpensesRequest $request, ExpenseService $expenses): AnonymousResourceCollection
    {
        $result = $expenses->list($request->user(), $request->validated());

        return ExpenseResource::collection($result['items'])->additional(['meta' => [
            'total' => $result['total'],
            'page' => $result['page'],
            'per_page' => $result['per_page'],
        ]]);
    }

    public function store(StoreExpenseRequest $request, ExpenseService $expenses): ExpenseResource
    {
        return ExpenseResource::make($expenses->create($request->user(), $request->validated()));
    }

    public function update(UpdateExpenseRequest $request, string $expense, ExpenseService $expenses): ExpenseResource
    {
        $owned = $expenses->findOwned($request->user(), $expense);

        return ExpenseResource::make($expenses->update($request->user(), $owned, $request->validated()));
    }

    public function destroy(string $expense, ExpenseService $expenses): Response
    {
        $user = request()->user();
        $expenses->delete($user, $expenses->findOwned($user, $expense));

        return response()->noContent();
    }
}
