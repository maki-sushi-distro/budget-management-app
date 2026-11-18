<?php

namespace App\Http\Resources;

use App\Services\Categories\CategoryService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $fields = app(CategoryService::class)->decrypt($request->user(), $this->resource);

        return [
            'id' => $this->resource->id,
            'name' => $fields['name'],
            'type' => $fields['type'],
            'created_at' => $fields['created_at'],
            'updated_at' => $fields['updated_at'],
        ];
    }
}
