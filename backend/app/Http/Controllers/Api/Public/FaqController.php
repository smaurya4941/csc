<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Requests\Public\ListFaqsRequest;
use App\Http\Resources\Public\FaqResource;
use App\Models\Faq;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;

class FaqController extends PublicController
{
    public function index(ListFaqsRequest $request): JsonResponse
    {
        $query = Faq::query()->public()->with(['category', 'service.category']);

        if ($request->filled('category')) {
            $category = ServiceCategory::query()->public()->where('slug', $request->validated('category'))->firstOrFail();

            // Direct FAQs plus service FAQs whose service belongs to the category.
            $query->where(fn ($q) => $q->where('faqs.category_id', $category->id)
                ->orWhereHas('service', fn ($s) => $s->where('category_id', $category->id)));
        } elseif ($request->filled('service_id')) {
            $service = Service::query()->public()->findOrFail((int) $request->validated('service_id'));
            $query->where('faqs.service_id', $service->id);
        } elseif ($request->validated('group') === 'general') {
            $query->whereNull('faqs.category_id')->whereNull('faqs.service_id');
        }

        $page = $query->ordered()->paginate($request->perPage(), ['faqs.*'], page: $request->page());

        return $this->collection($page, FaqResource::class);
    }
}
