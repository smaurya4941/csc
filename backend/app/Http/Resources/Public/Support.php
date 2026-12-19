<?php

namespace App\Http\Resources\Public;

use App\Models\ServiceCategory;
use Carbon\CarbonInterface;

/** Small shared mappers for nested public shapes. */
final class Support
{
    public static function timestamp(?CarbonInterface $date): ?string
    {
        return $date?->copy()->utc()->format('Y-m-d\TH:i:s\Z');
    }

    /** @return array{title: ?string, description: ?string} */
    public static function seo(?string $title, ?string $description): array
    {
        return ['title' => $title, 'description' => $description];
    }

    /** @return array{id: int, name: string, slug: string, path: string}|null */
    public static function categoryRef(?ServiceCategory $category): ?array
    {
        return $category ? [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'path' => $category->path(),
        ] : null;
    }
}
