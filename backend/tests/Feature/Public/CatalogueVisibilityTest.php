<?php

namespace Tests\Feature\Public;

use App\Models\BlogPost;
use App\Models\Faq;

class CatalogueVisibilityTest extends PublicApiTestCase
{
    public function test_inactive_category_and_its_services_are_hidden_everywhere(): void
    {
        $category = $this->category(['slug' => 'hidden', 'is_active' => false]);
        $service = $this->service($category, ['slug' => 'inside']);

        $this->getJson('/api/categories')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/categories/hidden')->assertNotFound();
        $this->getJson('/api/services')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/categories/hidden/services/inside')->assertNotFound();
        $this->getJson('/api/services?category=hidden')->assertNotFound();

        $this->assertTrue($service->fresh()->is_active, 'service own flag is untouched');
    }

    public function test_inactive_service_is_hidden_but_siblings_remain(): void
    {
        $category = $this->category(['slug' => 'c']);
        $this->service($category, ['slug' => 'off', 'is_active' => false]);
        $this->service($category, ['slug' => 'on']);

        $this->assertSame(['on'], $this->slugs($this->getJson('/api/services')->json()));
        $this->getJson('/api/categories/c/services/off')->assertNotFound();
        $this->getJson('/api/categories/c/services/on')->assertOk();
    }

    public function test_service_detail_requires_the_matching_category_slug(): void
    {
        $this->service($this->category(['slug' => 'a']), ['slug' => 'svc']);
        $this->category(['slug' => 'b']);

        $this->getJson('/api/categories/b/services/svc')->assertNotFound();
    }

    public function test_public_resources_do_not_leak_private_fields(): void
    {
        $this->service($this->category(['slug' => 'c']), ['slug' => 's']);

        $service = $this->getJson('/api/categories/c/services/s')->json('data');
        foreach (['is_active', 'category_id', 'price_type', 'created_at'] as $key) {
            $this->assertArrayNotHasKey($key, $service);
        }
        $this->assertArrayNotHasKey('is_active', $this->getJson('/api/categories/c')->json('data'));
    }

    public function test_detail_lists_only_public_related_services_and_faqs_in_order(): void
    {
        $category = $this->category(['slug' => 'c']);
        $main = $this->service($category, ['slug' => 'main']);
        $b = $this->service($category, ['slug' => 'b']);
        $a = $this->service($category, ['slug' => 'a']);
        $off = $this->service($category, ['slug' => 'off', 'is_active' => false]);
        $hiddenCategoryService = $this->service($this->category(['is_active' => false]), ['slug' => 'elsewhere']);

        $main->relatedServices()->attach([
            $b->id => ['sort_order' => 2], $a->id => ['sort_order' => 1],
            $off->id => ['sort_order' => 3], $hiddenCategoryService->id => ['sort_order' => 4],
        ]);
        Faq::factory()->create(['service_id' => $main->id, 'question' => 'Second?', 'sort_order' => 2]);
        Faq::factory()->create(['service_id' => $main->id, 'question' => 'First?', 'sort_order' => 1]);
        Faq::factory()->create(['service_id' => $main->id, 'question' => 'Inactive?', 'is_active' => false]);
        $main->steps()->create(['title' => 'Later', 'sort_order' => 2]);
        $main->steps()->create(['title' => 'Sooner', 'sort_order' => 1]);

        $data = $this->getJson('/api/categories/c/services/main')->assertOk()->json('data');

        $this->assertSame(['a', 'b'], array_column($data['related_services'], 'slug'));
        $this->assertSame(['First?', 'Second?'], array_column($data['faqs'], 'question'));
        $this->assertSame(['Sooner', 'Later'], array_column($data['steps'], 'title'));
    }

    public function test_draft_and_future_posts_are_not_public(): void
    {
        BlogPost::factory()->create(['slug' => 'live']);
        BlogPost::factory()->draft()->create(['slug' => 'draft']);
        BlogPost::factory()->scheduled()->create(['slug' => 'later']);

        $this->assertSame(['live'], $this->slugs($this->getJson('/api/blogs')->json()));
        $this->getJson('/api/blogs/draft')->assertNotFound();
        $this->getJson('/api/blogs/later')->assertNotFound();
    }

    public function test_blog_detail_has_related_services_and_up_to_three_other_posts(): void
    {
        $post = BlogPost::factory()->create(['slug' => 'main', 'published_at' => now()->subHours(10)]);
        foreach (range(1, 5) as $i) {
            BlogPost::factory()->create(['slug' => "other-$i", 'published_at' => now()->subHours($i)]);
        }
        BlogPost::factory()->draft()->create(['slug' => 'secret']);

        $category = $this->category();
        $live = $this->service($category, ['slug' => 'live']);
        $off = $this->service($category, ['slug' => 'off', 'is_active' => false]);
        $post->services()->attach([$live->id => ['sort_order' => 1], $off->id => ['sort_order' => 2]]);

        $data = $this->getJson('/api/blogs/main')->assertOk()->json('data');

        $this->assertSame(['live'], array_column($data['related_services'], 'slug'));
        $this->assertSame(['other-1', 'other-2', 'other-3'], array_column($data['related_posts'], 'slug'));
    }

    public function test_blogs_are_newest_first(): void
    {
        BlogPost::factory()->create(['slug' => 'old', 'published_at' => now()->subDays(5)]);
        BlogPost::factory()->create(['slug' => 'new', 'published_at' => now()->subDay()]);

        $this->assertSame(['new', 'old'], $this->slugs($this->getJson('/api/blogs')->json()));
    }

    public function test_legal_pages_are_limited_to_the_fixed_slugs(): void
    {
        $this->getJson('/api/legal-pages/privacy-policy')->assertOk()->assertJsonPath('data.path', '/privacy-policy');
        $this->getJson('/api/legal-pages/terms-and-conditions')->assertOk();
        $this->getJson('/api/legal-pages/disclaimer')->assertOk();
        $this->getJson('/api/legal-pages/anything-else')->assertNotFound();
    }
}
