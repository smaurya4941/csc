<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Requests\Public\ListCategoriesRequest;
use App\Http\Resources\Public\CategoryResource;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;

class CategoryController extends PublicController
{
    public function index(ListCategoriesRequest $request): JsonResponse
    {
        $page = ServiceCategory::query()
            ->public()
            ->with('image')
            ->when($request->has('featured'), fn ($q) => $q->where('is_featured', $request->boolean('featured')))
            ->ordered()
            ->paginate($request->perPage(), page: $request->page());

        return $this->collection($page, CategoryResource::class);
    }

    public function show(string $categorySlug): CategoryResource
    {
        return new CategoryResource(
            ServiceCategory::query()->public()->with('image')->where('slug', $categorySlug)->firstOrFail()
        );
    }
}
