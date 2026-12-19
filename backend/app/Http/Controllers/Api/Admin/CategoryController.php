<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Http\Resources\Admin\CategoryResource;
use App\Models\ServiceCategory;
use App\Services\Catalogue\CatalogueSlugManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CategoryController extends AdminController
{
    public function __construct(private readonly CatalogueSlugManager $slugs) {}

    public function index(ListRequest $request): JsonResponse
    {
        $page = ServiceCategory::query()
            ->with('image')->withCount('services')
            ->when($request->term(), fn ($q, $term) => $q->whereRaw("lower(service_categories.name) like ? escape '!'", [mb_strtolower($this->like($term))]))
            ->when($request->flag('is_active') !== null, fn ($q) => $q->where('is_active', $request->flag('is_active')))
            ->when($request->flag('is_featured') !== null, fn ($q) => $q->where('is_featured', $request->flag('is_featured')))
            ->ordered()
            ->paginate($request->perPage(), ['service_categories.*'], page: $request->page());

        return $this->collection($page, CategoryResource::class);
    }

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        $category = $this->slugs->saveCategory(new ServiceCategory, $request->validated());

        return $this->item(new CategoryResource($category->load('image')->loadCount('services')), 201);
    }

    public function show(ServiceCategory $category): JsonResponse
    {
        return $this->item(new CategoryResource($category->load('image')->loadCount('services')));
    }

    public function update(SaveCategoryRequest $request, ServiceCategory $category): JsonResponse
    {
        $category = $this->slugs->saveCategory($category, $request->validated());

        return $this->item(new CategoryResource($category->load('image')->loadCount('services')));
    }

    public function destroy(ServiceCategory $category): JsonResponse|Response
    {
        if ($category->services()->exists() || $category->faqs()->exists()) {
            return $this->conflict('This category still has services or FAQs. Move or delete them first.');
        }

        $category->delete();

        return response()->noContent();
    }
}
