<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Requests\Public\ListServicesRequest;
use App\Http\Resources\Public\ServiceDetailResource;
use App\Http\Resources\Public\ServiceSummaryResource;
use App\Models\Faq;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;

class ServiceController extends PublicController
{
    public function index(ListServicesRequest $request): JsonResponse
    {
        $category = $request->filled('category')
            ? ServiceCategory::query()->public()->where('slug', $request->validated('category'))->firstOrFail()
            : null;

        $page = Service::query()
            ->public()
            ->with('category')
            ->when($category, fn ($q) => $q->where('services.category_id', $category->id))
            ->when($request->has('featured'), fn ($q) => $q->where('services.is_featured', $request->boolean('featured')))
            ->when($request->filled('q'), fn ($q) => $q->whereRaw("services.name LIKE ? ESCAPE '!'", [$this->likeTerm($request->validated('q'))]))
            ->ordered()
            ->paginate($request->perPage(), ['services.*'], page: $request->page());

        return $this->collection($page, ServiceSummaryResource::class);
    }

    public function show(string $categorySlug, string $serviceSlug): ServiceDetailResource
    {
        $service = Service::query()
            ->public()
            ->with(['category', 'steps', 'documents'])
            ->where('services.slug', $serviceSlug)
            ->whereHas('category', fn ($q) => $q->where('slug', $categorySlug))
            ->firstOrFail();

        $service->setRelation('faqs', Faq::query()->public()
            ->with(['service.category', 'category'])
            ->where('faqs.service_id', $service->id)
            ->ordered()->get());

        $service->setRelation('relatedServices', $service->relatedServices()
            ->public()
            ->with('category')
            ->orderBy('related_services.sort_order')
            ->orderBy('services.id')
            ->get());

        return new ServiceDetailResource($service);
    }
}
