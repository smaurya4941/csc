<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Requests\Public\ListSitemapRequest;
use App\Http\Resources\Public\Support;
use App\Services\Public\SitemapBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class SitemapController extends PublicController
{
    public function index(ListSitemapRequest $request, SitemapBuilder $sitemap): JsonResponse
    {
        $entries = $sitemap->entries();
        $perPage = $request->perPage();
        $page = $request->page();

        $paginator = new LengthAwarePaginator(
            $entries->forPage($page, $perPage)->values()->all(),
            $entries->count(),
            $perPage,
            $page,
        );

        return $this->collection($paginator, map: fn (array $e) => [
            'path' => $e['path'],
            'last_modified' => Support::timestamp($e['last_modified']),
        ]);
    }
}
