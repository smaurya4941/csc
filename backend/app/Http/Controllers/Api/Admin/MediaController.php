<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\StoreMediaRequest;
use App\Http\Requests\Admin\UpdateMediaRequest;
use App\Http\Resources\Admin\MediaResource;
use App\Models\MediaAsset;
use App\Services\Admin\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class MediaController extends AdminController
{
    public function __construct(private readonly MediaService $media) {}

    public function index(ListRequest $request): JsonResponse
    {
        $page = MediaAsset::query()
            ->when($request->term(), fn ($q, $term) => $q->whereRaw("lower(alt_text) like ? escape '!'", [mb_strtolower($this->like($term))]))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate($request->perPage(), page: $request->page());

        return $this->collection($page, MediaResource::class);
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        return $this->item(new MediaResource($this->media->store($request->file('file'), $request->validated('alt_text'))), 201);
    }

    public function show(MediaAsset $media): JsonResponse
    {
        return $this->item(new MediaResource($media));
    }

    public function update(UpdateMediaRequest $request, MediaAsset $media): JsonResponse
    {
        $media->update($request->validated());

        return $this->item(new MediaResource($media->refresh()));
    }

    public function destroy(MediaAsset $media): JsonResponse|Response
    {
        if (! $this->media->delete($media)) {
            return $this->conflict('This image is still in use. Replace it where it is used first.');
        }

        return response()->noContent();
    }
}
