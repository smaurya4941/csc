<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class AdminController extends Controller
{
    /** @param class-string<JsonResource> $resource */
    protected function collection(LengthAwarePaginator $page, string $resource): JsonResponse
    {
        return response()->json([
            'data' => $resource::collection(collect($page->items()))->resolve(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => max(1, $page->lastPage()),
            ],
        ]);
    }

    /** Wrap a single resource in {"data": ...}. */
    protected function item(JsonResource $resource, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $resource->resolve()], $status);
    }

    protected function conflict(string $message, string $code = 'has_dependencies'): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code], 409);
    }

    /** Escape LIKE wildcards; pair with ESCAPE '!'. */
    protected function like(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }
}
