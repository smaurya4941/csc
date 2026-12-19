<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\LegalPage;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * LOCAL DEMONSTRATION ONLY. Imports the dummy catalogue in
 * database/seeders/data/dummy-content.json (the single, isolated home of the
 * placeholder business data; the frontend now reads everything from the API).
 * All values are dummy and will be replaced by the owner. Never runs in production.
 */
class DummyContentSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The dummy content importer must never run in production.');
        }

        $path = env('DUMMY_FIXTURES_PATH', database_path('seeders/data/dummy-content.json'));

        if (! is_file($path)) {
            throw new RuntimeException("Dummy fixtures not found at {$path}.");
        }

        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            $this->settings($data['settings']);
            $this->catalogue($data);
            $this->faqs($data['faqs']);
            $this->blogs($data['blogs']);
            $this->legal($data['legal_pages']);
        });
    }

    private function settings(array $s): void
    {
        $settings = SiteSetting::query()->find(SiteSetting::SINGLETON_ID) ?? new SiteSetting;
        $settings->fill(collect($s)->except(['logo', 'favicon', 'default_share_image', 'privacy_policy_version', 'updated_at'])->all());
        $settings->id = SiteSetting::SINGLETON_ID;
        $settings->save();
    }

    private function catalogue(array $data): void
    {
        $categoryIds = [];
        foreach ($data['categories'] as $c) {
            $category = ServiceCategory::query()->firstOrNew(['slug' => $c['slug']]);
            $category->fill([
                'name' => $c['name'], 'description' => $c['description'], 'icon_key' => $c['icon_key'],
                'sort_order' => $c['sort_order'], 'is_active' => true, 'is_featured' => $c['is_featured'],
                'seo_title' => $c['seo']['title'], 'seo_description' => $c['seo']['description'],
            ])->save();
            $categoryIds[$c['id']] = $category->id;
        }

        $serviceIds = [];

        foreach ($data['services'] as $s) {
            $service = Service::query()->firstOrNew(['category_id' => $categoryIds[$s['category']['id']], 'slug' => $s['slug']]);
            $service->fill([
                'name' => $s['name'], 'short_description' => $s['short_description'], 'description' => $s['description'],
                'icon_key' => $s['icon_key'], 'price_type' => $s['price']['type'], 'price_amount' => $s['price']['amount'],
                'price_unit' => $s['price']['unit'], 'price_note' => $s['price']['note'], 'turnaround' => $s['turnaround'],
                'sort_order' => $s['sort_order'], 'is_active' => true, 'is_featured' => $s['is_featured'],
                'seo_title' => $s['seo']['title'], 'seo_description' => $s['seo']['description'],
            ])->save();
            $serviceIds[$s['id']] = $service->id;

            $service->steps()->delete();
            $service->documents()->delete();
            $service->steps()->createMany(array_map(fn ($x) => [
                'title' => $x['title'], 'description' => $x['description'], 'sort_order' => $x['sort_order'],
            ], $s['steps']));
            $service->documents()->createMany(array_map(fn ($x) => [
                'name' => $x['name'], 'note' => $x['note'], 'group_name' => $x['group_name'], 'sort_order' => $x['sort_order'],
            ], $s['required_documents']));
        }

        foreach ($data['services'] as $s) {
            $sync = [];
            foreach ($s['related_service_ids'] as $i => $relatedId) {
                $sync[$serviceIds[$relatedId]] = ['sort_order' => $i + 1];
            }
            Service::query()->find($serviceIds[$s['id']])->relatedServices()->sync($sync);
        }

        $this->serviceIds = $serviceIds;
        $this->categoryIds = $categoryIds;
    }

    private array $serviceIds = [];

    private array $categoryIds = [];

    private function faqs(array $faqs): void
    {
        Faq::query()->delete();

        foreach ($faqs as $f) {
            // Service FAQs derive their category from the service; only one scope is stored.
            Faq::query()->create([
                'service_id' => $f['service'] ? $this->serviceIds[$f['service']['id']] : null,
                'category_id' => ! $f['service'] && $f['category'] ? $this->categoryIds[$f['category']['id']] : null,
                'question' => $f['question'], 'answer' => $f['answer'],
                'sort_order' => $f['sort_order'], 'is_active' => true,
            ]);
        }
    }

    private function blogs(array $blogs): void
    {
        foreach ($blogs as $b) {
            $post = BlogPost::query()->firstOrNew(['slug' => $b['slug']]);
            $post->fill([
                'title' => $b['title'], 'excerpt' => $b['excerpt'], 'content' => $b['content'],
                'author_name' => $b['author_name'], 'status' => BlogPost::STATUS_PUBLISHED,
                'published_at' => Carbon::parse($b['published_at']),
                'seo_title' => $b['seo']['title'], 'seo_description' => $b['seo']['description'],
            ])->save();

            $sync = [];
            foreach ($b['related_service_ids'] as $i => $serviceId) {
                $sync[$this->serviceIds[$serviceId]] = ['sort_order' => $i + 1];
            }
            $post->services()->sync($sync);
        }
    }

    private function legal(array $pages): void
    {
        foreach ($pages as $p) {
            $page = LegalPage::query()->firstOrNew(['slug' => $p['slug']]);
            $page->fill(['title' => $p['title'], 'content' => $p['content'], 'version' => $p['version'],
                'seo_title' => $p['seo']['title'], 'seo_description' => $p['seo']['description']])->save();
        }
    }
}
