<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\SaveServiceRequest;
use App\Http\Resources\Admin\ServiceDetailResource;
use App\Http\Resources\Admin\ServiceResource;
use App\Models\Inquiry;
use App\Models\Service;
use App\Services\Admin\ServiceWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ServiceController extends AdminController
{
    public function __construct(private readonly ServiceWriter $writer) {}

    public function index(ListRequest $request): JsonResponse
    {
        $page = Service::query()
            ->with('category')
            ->when($request->term(), fn ($q, $term) => $q->whereRaw("lower(services.name) like ? escape '!'", [mb_strtolower($this->like($term))]))
            ->when($request->validated('category_id'), fn ($q, $id) => $q->where('services.category_id', $id))
            ->when($request->flag('is_active') !== null, fn ($q) => $q->where('services.is_active', $request->flag('is_active')))
            ->when($request->flag('is_featured') !== null, fn ($q) => $q->where('services.is_featured', $request->flag('is_featured')))
            ->ordered()
            ->paginate($request->perPage(), ['services.*'], page: $request->page());

        return $this->collection($page, ServiceResource::class);
    }

    public function store(SaveServiceRequest $request): JsonResponse
    {
        $service = $this->writer->save(null, $request->validated());

        return $this->item($this->detail($service), 201);
    }

    public function show(Service $service): JsonResponse
    {
        return $this->item($this->detail($service));
    }

    public function update(SaveServiceRequest $request, Service $service): JsonResponse
    {
        $service = $this->writer->save($service, $request->validated());

        return $this->item($this->detail($service));
    }

    public function destroy(Service $service): JsonResponse|Response
    {
        if (Inquiry::query()->where('service_id', $service->id)->exists()) {
            return $this->conflict('Inquiries exist for this service. Deactivate it instead of deleting.');
        }

        $service->delete();

        return response()->noContent();
    }

    private function detail(Service $service): ServiceDetailResource
    {
        $service = Service::query()->with([
            'category', 'steps', 'documents', 'relatedServices.category',
            'faqs' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            'faqs.category', 'faqs.service.category',
        ])->findOrFail($service->id);

        return new ServiceDetailResource($service);
    }
}
