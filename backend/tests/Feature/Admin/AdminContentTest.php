<?php

namespace Tests\Feature\Admin;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\LegalPage;
use App\Models\MediaAsset;
use App\Models\SiteSetting;

class AdminContentTest extends ManagementTestCase
{
    public function test_faq_crud_and_scope_rules(): void
    {
        $category = $this->category();
        $service = $this->service($category);

        $id = $this->postJson('/api/admin/faqs', ['question' => 'How long?', 'answer' => 'A week.', 'service_id' => $service->id])
            ->assertCreated()->assertJsonPath('data.service_id', $service->id)->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.is_active', false)->json('data.id');

        $this->postJson('/api/admin/faqs', ['question' => 'Both?', 'answer' => 'No.', 'service_id' => $service->id, 'category_id' => $category->id])
            ->assertJsonValidationErrors('service_id');
        $this->patchJson("/api/admin/faqs/$id", ['category_id' => $category->id])->assertJsonValidationErrors('service_id');
        $this->patchJson("/api/admin/faqs/$id", ['category_id' => $category->id, 'service_id' => null])->assertOk()
            ->assertJsonPath('data.service_id', null)->assertJsonPath('data.category_id', $category->id);

        $this->getJson("/api/admin/faqs?category_id={$category->id}")->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/faqs?is_active=1')->assertJsonPath('meta.total', 0);
        $this->deleteJson("/api/admin/faqs/$id")->assertNoContent();
        $this->assertDatabaseMissing('faqs', ['id' => $id]);
    }

    public function test_faq_category_filter_includes_service_derived_category(): void
    {
        $category = $this->category();
        $service = $this->service($category);
        Faq::factory()->create(['service_id' => $service->id]);
        Faq::factory()->create(['category_id' => $category->id]);
        Faq::factory()->create();

        $this->getJson("/api/admin/faqs?category_id={$category->id}")->assertJsonPath('meta.total', 2);
        $this->getJson("/api/admin/faqs?service_id={$service->id}")->assertJsonPath('meta.total', 1);
    }

    public function test_blog_publish_flow(): void
    {
        $payload = ['title' => 'Hello', 'slug' => 'hello', 'excerpt' => 'Short', 'content' => "Para one.\n\nPara two.", 'author_name' => 'Prachaar'];

        $id = $this->postJson('/api/admin/blogs', $payload)->assertCreated()
            ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.published_at', null)->assertJsonPath('data.is_public', false)
            ->json('data.id');
        $this->getJson('/api/blogs/hello')->assertNotFound();

        // Publishing without a date stamps "now"; the post becomes public.
        $this->patchJson("/api/admin/blogs/$id", ['status' => 'published'])->assertOk()
            ->assertJsonPath('data.is_public', true)->assertJsonPath('data.content', $payload['content']);
        $this->assertNotNull(BlogPost::find($id)->published_at);
        $this->getJson('/api/blogs/hello')->assertOk();

        $this->patchJson("/api/admin/blogs/$id", ['status' => 'draft'])->assertOk();
        $this->getJson('/api/blogs/hello')->assertNotFound();
        $this->getJson('/api/admin/blogs?status=draft')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/blogs?status=published')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/admin/blogs?status=bogus')->assertUnprocessable();
    }

    public function test_blog_rejects_future_dates_html_and_slug_conflicts(): void
    {
        $base = ['title' => 'Title', 'slug' => 't', 'excerpt' => 'e', 'content' => 'c', 'author_name' => 'a'];

        $this->postJson('/api/admin/blogs', $base + ['status' => 'published', 'published_at' => now()->addDay()->toIso8601String()])
            ->assertJsonValidationErrors('published_at');
        $this->postJson('/api/admin/blogs', ['content' => '<script>alert(1)</script>'] + $base)->assertJsonValidationErrors('content');
        $this->postJson('/api/admin/blogs', $base)->assertCreated();
        $this->postJson('/api/admin/blogs', $base)->assertJsonValidationErrors('slug');
    }

    public function test_blog_slug_change_records_redirect_and_related_services_replace_atomically(): void
    {
        $service = $this->service(null, ['is_active' => false]);
        $post = BlogPost::factory()->create(['slug' => 'before']);

        $this->patchJson("/api/admin/blogs/{$post->id}", ['slug' => 'after', 'related_services' => [['service_id' => $service->id]]])
            ->assertOk()->assertJsonPath('data.related_services.0.service_id', $service->id)
            ->assertJsonPath('data.related_services.0.is_public', false);

        $this->assertDatabaseHas('url_redirects', ['source_path' => '/blog/before', 'blog_post_id' => $post->id]);
        $this->patchJson("/api/admin/blogs/{$post->id}", ['title' => 'Only title'])->assertJsonCount(1, 'data.related_services');
        $this->patchJson("/api/admin/blogs/{$post->id}", ['related_services' => []])->assertJsonCount(0, 'data.related_services');
    }

    public function test_deleting_a_blog_removes_it(): void
    {
        $post = BlogPost::factory()->create();
        $this->deleteJson("/api/admin/blogs/{$post->id}")->assertNoContent();
        $this->assertDatabaseMissing('blog_posts', ['id' => $post->id]);
    }

    public function test_legal_pages_list_edit_and_versioning(): void
    {
        $this->getJson('/api/admin/legal-pages')->assertOk()->assertJsonCount(3, 'data');

        $before = LegalPage::privacyPolicyVersion();
        $this->patchJson('/api/admin/legal-pages/privacy-policy', ['seo_title' => 'Privacy'])->assertOk()
            ->assertJsonPath('data.version', $before)->assertJsonPath('data.seo_title', 'Privacy');
        $this->patchJson('/api/admin/legal-pages/privacy-policy', ['content' => 'New policy text'])->assertOk()
            ->assertJsonPath('data.version', $before + 1);
        // Re-sending identical text keeps the version.
        $this->patchJson('/api/admin/legal-pages/privacy-policy', ['content' => 'New policy text'])->assertJsonPath('data.version', $before + 1);

        $this->patchJson('/api/admin/legal-pages/privacy-policy', ['slug' => 'x'])->assertJsonValidationErrors('slug');
        $this->getJson('/api/admin/legal-pages/nope')->assertNotFound();
        $this->deleteJson('/api/admin/legal-pages/privacy-policy')->assertStatus(405);
    }

    public function test_settings_update_merges_and_validates(): void
    {
        $this->getJson('/api/admin/settings')->assertOk()->assertJsonStructure(['data' => ['site_name', 'logo_id', 'effective_allow_indexing', 'created_at']]);

        $this->patchJson('/api/admin/settings', [
            'site_name' => 'Prachaar Demo', 'phones' => ['+919876500001'], 'whatsapp_number' => '+919876500001',
            'social_links' => [['label' => 'Site', 'url' => 'https://example.test/x']],
            'statistics' => [['value' => '10+', 'label' => 'Years']],
            'page_seo' => ['home' => ['title' => 'Home title', 'description' => 'Home desc']],
        ])->assertOk()->assertJsonPath('data.site_name', 'Prachaar Demo')->assertJsonPath('data.phones.0', '+919876500001')
            ->assertJsonPath('data.page_seo.home.title', 'Home title');

        // A second partial update keeps everything omitted, including other pages' SEO.
        $this->patchJson('/api/admin/settings', ['page_seo' => ['about' => ['title' => 'About']]])->assertOk()
            ->assertJsonPath('data.page_seo.home.title', 'Home title')->assertJsonPath('data.page_seo.about.title', 'About')
            ->assertJsonPath('data.site_name', 'Prachaar Demo');

        $this->assertSame(1, SiteSetting::count());
        $this->getJson('/api/settings')->assertJsonPath('data.site_name', 'Prachaar Demo');
    }

    public function test_settings_validation_rules(): void
    {
        $bad = fn (array $data, string $key) => $this->patchJson('/api/admin/settings', $data)->assertUnprocessable()->assertJsonValidationErrors($key);

        $bad(['phones' => ['12345']], 'phones.0');
        $bad(['phones' => ['+919876500001', '+919876500002', '+919876500003', '+919876500004']], 'phones');
        $bad(['social_links' => [['label' => 'X', 'url' => 'http://insecure.test']]], 'social_links.0.url');
        $bad(['social_links' => [['label' => 'X', 'url' => 'javascript:alert(1)']]], 'social_links.0.url');
        $bad(['social_links' => [['label' => 'X', 'url' => 'https://a.test', 'extra' => 1]]], 'social_links.0.extra');
        $bad(['map_url' => 'ftp://x.test'], 'map_url');
        $bad(['email' => 'not-an-email'], 'email');
        $bad(['default_title_template' => 'No placeholder'], 'default_title_template');
        $bad(['testimonials' => [['quote' => 'q', 'display_name' => 'n', 'role' => 'r', 'rating' => 6]]], 'testimonials.0.rating');
        $bad(['page_seo' => ['checkout' => ['title' => 'x']]], 'page_seo.checkout');
        $bad(['site_name' => null], 'site_name');
        $bad(['site_name' => '<b>x</b>'], 'site_name');
        $bad(['id' => 2], 'id');
        $bad(['created_at' => 'now'], 'created_at');
        $bad(['hero_trust_items' => ['a', 'b', 'c', 'd']], 'hero_trust_items');
    }

    public function test_favicon_must_be_png_and_images_must_exist(): void
    {
        $jpeg = MediaAsset::query()->create(['path' => 'media/a.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 10, 'width' => 5, 'height' => 5, 'alt_text' => 'a']);
        $png = MediaAsset::query()->create(['path' => 'media/a.png', 'mime_type' => 'image/png', 'size_bytes' => 10, 'width' => 5, 'height' => 5, 'alt_text' => 'a']);

        $this->patchJson('/api/admin/settings', ['favicon_id' => $jpeg->id])->assertJsonValidationErrors('favicon_id');
        $this->patchJson('/api/admin/settings', ['logo_id' => 999])->assertJsonValidationErrors('logo_id');
        $this->patchJson('/api/admin/settings', ['favicon_id' => $png->id, 'logo_id' => $jpeg->id])->assertOk()
            ->assertJsonPath('data.favicon_id', $png->id)->assertJsonPath('data.logo.id', $jpeg->id);
    }

    public function test_indexing_stays_off_in_demo_or_non_production_regardless_of_the_flag(): void
    {
        $this->patchJson('/api/admin/settings', ['allow_indexing' => true, 'is_demo' => true])->assertOk()
            ->assertJsonPath('data.allow_indexing', true)->assertJsonPath('data.effective_allow_indexing', false);
        $this->getJson('/api/settings')->assertJsonPath('data.allow_indexing', false);
    }
}
