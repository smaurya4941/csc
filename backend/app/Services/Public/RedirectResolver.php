<?php

namespace App\Services\Public;

use App\Models\UrlRedirect;

class RedirectResolver
{
    /** Current canonical path for a historical path, only when the target is public. */
    public function resolve(string $normalizedPath): ?string
    {
        $alias = UrlRedirect::query()->where('source_path', $normalizedPath)->first();

        if (! $alias) {
            return null;
        }

        if ($alias->category_id) {
            $category = $alias->category()->public()->first();

            return $category?->path();
        }

        if ($alias->service_id) {
            $service = $alias->service()->public()->with('category')->first();

            return $service?->path();
        }

        $post = $alias->blogPost()->published()->first();

        return $post?->path();
    }
}
