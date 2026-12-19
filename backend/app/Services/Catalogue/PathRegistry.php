<?php

namespace App\Services\Catalogue;

use App\Models\BlogPost;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\UrlRedirect;
use App\Support\PublicPath;
use Illuminate\Database\Eloquent\Model;

/**
 * Answers "is this public path already spoken for?" across fixed pages, current
 * canonical paths of every entity (public or not, so drafts keep their
 * addresses) and historical redirect aliases.
 */
class PathRegistry
{
    /**
     * @param  Model|null  $owner  entity allowed to hold the path (its own row and aliases do not count)
     */
    public function isTaken(string $path, ?Model $owner = null): bool
    {
        if (in_array($path, PublicPath::reserved(), true)) {
            return true;
        }

        return $this->canonicalOwnedByOther($path, $owner) || $this->aliasOwnedByOther($path, $owner);
    }

    private function canonicalOwnedByOther(string $path, ?Model $owner): bool
    {
        $segments = explode('/', trim($path, '/'));

        if ($segments[0] === 'services' && count($segments) === 2) {
            return ServiceCategory::query()
                ->where('slug', $segments[1])
                ->when($owner instanceof ServiceCategory, fn ($q) => $q->where('id', '<>', $owner->getKey()))
                ->exists();
        }

        if ($segments[0] === 'services' && count($segments) === 3) {
            return Service::query()
                ->where('slug', $segments[2])
                ->whereHas('category', fn ($q) => $q->where('slug', $segments[1]))
                ->when($owner instanceof Service, fn ($q) => $q->where('id', '<>', $owner->getKey()))
                ->exists();
        }

        if ($segments[0] === 'blog' && count($segments) === 2) {
            return BlogPost::query()
                ->where('slug', $segments[1])
                ->when($owner instanceof BlogPost, fn ($q) => $q->where('id', '<>', $owner->getKey()))
                ->exists();
        }

        return false;
    }

    private function aliasOwnedByOther(string $path, ?Model $owner): bool
    {
        $alias = UrlRedirect::query()->where('source_path', $path)->first();

        if (! $alias) {
            return false;
        }

        return ! $this->aliasBelongsTo($alias, $owner);
    }

    public function aliasBelongsTo(UrlRedirect $alias, ?Model $owner): bool
    {
        return match (true) {
            $owner instanceof ServiceCategory => $alias->category_id === $owner->getKey(),
            $owner instanceof Service => $alias->service_id === $owner->getKey(),
            $owner instanceof BlogPost => $alias->blog_post_id === $owner->getKey(),
            default => false,
        };
    }
}
