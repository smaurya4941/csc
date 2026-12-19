<?php

namespace App\Services\Public;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\LegalPage;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SiteSetting;
use App\Support\PublicPath;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Canonical public paths with accurate last-modified timestamps. The site has
 * hundreds of URLs at most, so the list is assembled from narrow column
 * selects and paginated in memory, ordered by path.
 */
class SitemapBuilder
{
    /** @return Collection<int, array{path: string, last_modified: ?CarbonInterface}> */
    public function entries(): Collection
    {
        $settings = SiteSetting::query()->find(SiteSetting::SINGLETON_ID);

        if (! $settings || ! $settings->sitemap_enabled) {
            return collect();
        }

        $categories = ServiceCategory::query()->public()->get(['id', 'slug', 'updated_at']);
        $services = Service::query()->public()->with('category:id,slug')->get(['services.id', 'category_id', 'slug', 'updated_at']);
        $posts = BlogPost::query()->published()->get(['slug', 'updated_at']);
        $legal = LegalPage::query()->get(['slug', 'updated_at']);

        $latestServiceByCategory = $services->groupBy('category_id')->map(fn ($g) => $g->max('updated_at'));

        $entries = collect();
        $siteWide = $settings->updated_at;

        $fixed = [
            '/' => $siteWide,
            '/services' => $this->latest([$categories->max('updated_at'), $services->max('updated_at')]),
            '/about' => $siteWide,
            '/contact' => $siteWide,
            '/blog' => $posts->max('updated_at'),
            '/faqs' => Faq::query()->public()->max('faqs.updated_at'),
        ];

        foreach ($fixed as $path => $modified) {
            $entries->push($this->entry($path, $modified));
        }

        foreach ($categories as $category) {
            $entries->push($this->entry(
                PublicPath::category($category->slug),
                $this->latest([$category->updated_at, $latestServiceByCategory[$category->id] ?? null]),
            ));
        }

        foreach ($services as $service) {
            $entries->push($this->entry(PublicPath::service($service->category->slug, $service->slug), $service->updated_at));
        }

        foreach ($posts as $post) {
            $entries->push($this->entry(PublicPath::blog($post->slug), $post->updated_at));
        }

        foreach ($legal as $page) {
            $entries->push($this->entry(PublicPath::legal($page->slug), $page->updated_at));
        }

        return $entries->sortBy('path', SORT_STRING)->values();
    }

    /** @param array<int, mixed> $candidates */
    private function latest(array $candidates): ?CarbonInterface
    {
        $dates = collect($candidates)->filter()->map(fn ($d) => $d instanceof CarbonInterface ? $d : Carbon::parse($d));

        return $dates->isEmpty() ? null : $dates->max();
    }

    /** @return array{path: string, last_modified: ?CarbonInterface} */
    private function entry(string $path, mixed $modified): array
    {
        return ['path' => $path, 'last_modified' => $this->latest([$modified])];
    }
}
