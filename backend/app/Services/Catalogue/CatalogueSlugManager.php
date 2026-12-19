<?php

namespace App\Services\Catalogue;

use App\Models\BlogPost;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SiteSetting;
use App\Models\UrlRedirect;
use App\Support\PublicPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only sanctioned way to change a slug (or reassign a service's category).
 *
 * Every change runs in one transaction that first locks the singleton settings
 * row (serialising all path-affecting writes), verifies that the new canonical
 * path(s) are free, saves the entity and records the previous path(s) as
 * redirect aliases pointing directly at the entity, so there are never chains.
 * Admin modules (Phase 10) call these methods instead of saving models directly.
 */
class CatalogueSlugManager
{
    public function __construct(private readonly PathRegistry $paths) {}

    /** @param array<string, mixed> $attributes */
    public function saveCategory(ServiceCategory $category, array $attributes): ServiceCategory
    {
        return $this->serialised(function () use ($category, $attributes) {
            $category->loadMissing('services');
            $oldCategoryPath = $category->exists ? $category->path() : null;
            $oldServicePaths = $category->exists
                ? $category->services->mapWithKeys(fn (Service $s) => [$s->getKey() => PublicPath::service($category->getOriginal('slug'), $s->slug)])
                : collect();

            $category->fill($attributes);
            $newPath = $category->path();

            $this->assertFree($newPath, $category, 'slug', $oldCategoryPath);

            foreach ($category->services as $service) {
                $this->assertFree(PublicPath::service($category->slug, $service->slug), $service, 'slug', $oldServicePaths[$service->getKey()] ?? null);
            }

            $category->save();

            if ($oldCategoryPath !== null && $oldCategoryPath !== $newPath) {
                $this->rememberAlias($oldCategoryPath, $category);
                $this->releaseAlias($newPath, $category);

                foreach ($category->services as $service) {
                    $this->rememberAlias($oldServicePaths[$service->getKey()], $service);
                    $this->releaseAlias(PublicPath::service($category->slug, $service->slug), $service);
                }
            }

            return $category->refresh();
        });
    }

    /** @param array<string, mixed> $attributes */
    public function saveService(Service $service, array $attributes): Service
    {
        return $this->serialised(function () use ($service, $attributes) {
            $oldPath = $service->exists ? $service->load('category')->path() : null;

            $service->fill($attributes);
            $service->load('category');
            $newPath = $service->path();

            $this->assertFree($newPath, $service, 'slug', $oldPath);
            $service->save();

            if ($oldPath !== null && $oldPath !== $newPath) {
                $this->rememberAlias($oldPath, $service);
            }
            $this->releaseAlias($newPath, $service);

            return $service->refresh();
        });
    }

    /** @param array<string, mixed> $attributes */
    public function saveBlog(BlogPost $post, array $attributes): BlogPost
    {
        return $this->serialised(function () use ($post, $attributes) {
            $oldPath = $post->exists ? $post->path() : null;

            $post->fill($attributes);
            $newPath = $post->path();

            $this->assertFree($newPath, $post, 'slug', $oldPath);
            $post->save();

            if ($oldPath !== null && $oldPath !== $newPath) {
                $this->rememberAlias($oldPath, $post);
            }
            $this->releaseAlias($newPath, $post);

            return $post->refresh();
        });
    }

    private function serialised(callable $work): mixed
    {
        return DB::transaction(function () use ($work) {
            SiteSetting::query()->whereKey(SiteSetting::SINGLETON_ID)->lockForUpdate()->first();

            return $work();
        });
    }

    private function assertFree(string $path, Model $owner, string $field, ?string $unchangedFrom): void
    {
        if ($path === $unchangedFrom) {
            return;
        }

        if ($this->paths->isTaken($path, $owner)) {
            throw ValidationException::withMessages([
                $field => ['This URL path is already in use or reserved by an earlier address.'],
            ]);
        }
    }

    private function rememberAlias(string $path, Model $target): void
    {
        $column = match (true) {
            $target instanceof ServiceCategory => 'category_id',
            $target instanceof Service => 'service_id',
            $target instanceof BlogPost => 'blog_post_id',
        };

        UrlRedirect::query()->updateOrCreate(['source_path' => $path], [
            'category_id' => null, 'service_id' => null, 'blog_post_id' => null,
            $column => $target->getKey(),
        ]);
    }

    /** A path that becomes canonical again stops being an alias of the same target. */
    private function releaseAlias(string $path, Model $owner): void
    {
        $alias = UrlRedirect::query()->where('source_path', $path)->first();

        if ($alias && $this->paths->aliasBelongsTo($alias, $owner)) {
            $alias->delete();
        }
    }
}
