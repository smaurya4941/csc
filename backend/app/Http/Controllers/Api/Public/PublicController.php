<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class PublicController extends Controller
{
    /**
     * Common collection envelope: {"data": [...], "meta": {current_page, per_page, total, last_page}}.
     *
     * @param  class-string<JsonResource>|null  $resource
     */
    protected function collection(LengthAwarePaginator $page, ?string $resource = null, ?callable $map = null): JsonResponse
    {
        $items = $map
            ? collect($page->items())->map($map)->all()
            : $resource::collection(collect($page->items()))->resolve();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => max(1, $page->lastPage()),
            ],
        ]);
    }

    /**
     * Escape LIKE wildcards so user input is matched literally. Pair with
     * `ESCAPE '!'` (portable across MySQL/MariaDB and SQLite).
     */
    protected function likeTerm(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }
}
