<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\UpdateLegalPageRequest;
use App\Http\Resources\Admin\LegalPageResource;
use App\Models\LegalPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class LegalPageController extends AdminController
{
    public function index(ListRequest $request): JsonResponse
    {
        $page = LegalPage::query()
            ->when($request->term(), fn ($q, $term) => $q->whereRaw("lower(title) like ? escape '!'", [mb_strtolower($this->like($term))]))
            ->orderBy('id')
            ->paginate($request->perPage(), page: $request->page());

        return $this->collection($page, LegalPageResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        return $this->item(new LegalPageResource($this->find($slug)));
    }

    public function update(UpdateLegalPageRequest $request, string $slug): JsonResponse
    {
        $page = DB::transaction(function () use ($request, $slug) {
            $page = LegalPage::query()->where('slug', $slug)->lockForUpdate()->firstOrFail();
            $data = $request->validated();

            // The version identifies the policy text visitors consent to.
            if (isset($data['title']) && $data['title'] !== $page->title || isset($data['content']) && $data['content'] !== $page->content) {
                $data['version'] = $page->version + 1;
            }

            $page->update($data);

            return $page;
        });

        return $this->item(new LegalPageResource($page->refresh()));
    }

    private function find(string $slug): LegalPage
    {
        return LegalPage::query()->where('slug', $slug)->firstOrFail();
    }
}
