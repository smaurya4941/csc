<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\SaveFaqRequest;
use App\Http\Resources\Admin\FaqResource;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class FaqController extends AdminController
{
    public function index(ListRequest $request): JsonResponse
    {
        $category = $request->validated('category_id');

        $page = $this->query()
            ->when($request->term(), fn ($q, $term) => $q->whereRaw("lower(faqs.question) like ? escape '!'", [mb_strtolower($this->like($term))]))
            ->when($request->flag('is_active') !== null, fn ($q) => $q->where('faqs.is_active', $request->flag('is_active')))
            ->when($request->validated('service_id'), fn ($q, $id) => $q->where('faqs.service_id', $id))
            // Matches the direct category or the category of the linked service.
            ->when($category, fn ($q) => $q->where(fn ($w) => $w->where('faqs.category_id', $category)
                ->orWhereHas('service', fn ($s) => $s->where('category_id', $category))))
            ->ordered()
            ->paginate($request->perPage(), ['faqs.*'], page: $request->page());

        return $this->collection($page, FaqResource::class);
    }

    public function store(SaveFaqRequest $request): JsonResponse
    {
        $faq = Faq::query()->create($request->validated());

        return $this->item(new FaqResource($this->fresh($faq)), 201);
    }

    public function show(Faq $faq): JsonResponse
    {
        return $this->item(new FaqResource($this->fresh($faq)));
    }

    public function update(SaveFaqRequest $request, Faq $faq): JsonResponse
    {
        $faq->update($request->validated());

        return $this->item(new FaqResource($this->fresh($faq)));
    }

    public function destroy(Faq $faq): Response
    {
        $faq->delete();

        return response()->noContent();
    }

    private function query()
    {
        return Faq::query()->with(['category', 'service.category']);
    }

    private function fresh(Faq $faq): Faq
    {
        return $this->query()->findOrFail($faq->id);
    }
}
