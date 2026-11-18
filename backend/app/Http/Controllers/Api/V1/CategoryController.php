<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Categories\MergeCategoryRequest;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Services\Categories\CategoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(CategoryService $categories): AnonymousResourceCollection
    {
        return CategoryResource::collection($categories->list(request()->user()));
    }

    public function store(StoreCategoryRequest $request, CategoryService $categories): CategoryResource
    {
        return CategoryResource::make($categories->create($request->user(), $request->validated()));
    }

    public function update(
        UpdateCategoryRequest $request,
        string $category,
        CategoryService $categories,
    ): CategoryResource {
        $owned = $categories->findOwned($request->user(), $category);

        return CategoryResource::make($categories->update($request->user(), $owned, $request->validated()));
    }

    public function destroy(string $category, CategoryService $categories): Response
    {
        $user = request()->user();
        $categories->delete($user, $categories->findOwned($user, $category));

        return response()->noContent();
    }

    public function merge(
        MergeCategoryRequest $request,
        string $category,
        CategoryService $categories,
    ): Response {
        $source = $categories->findOwned($request->user(), $category);
        $target = $categories->findOwned($request->user(), $request->validated('target_category_id'));
        $categories->merge($request->user(), $source, $target);

        return response()->noContent();
    }
}
