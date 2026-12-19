<?php

namespace Tests\Feature\Public;

use App\Models\BlogPost;
use App\Models\LegalPage;
use App\Models\SiteSetting;

class SettingsAndSitemapTest extends PublicApiTestCase
{
    public function test_settings_expose_the_public_contract_with_safe_defaults(): void
    {
        $data = $this->getJson('/api/settings')->assertOk()->json('data');

        $this->assertSame('Prachaar', $data['site_name']);
        $this->assertTrue($data['is_demo']);
        $this->assertFalse($data['allow_indexing']);
        $this->assertSame(1, $data['privacy_policy_version']);
        $this->assertSame(['home', 'services', 'about', 'contact', 'blog', 'faqs'], array_keys($data['page_seo']));
        $this->assertSame(['title' => null, 'description' => null], $data['page_seo']['home']);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertArrayNotHasKey('logo_id', $data);
    }

    public function test_indexing_stays_off_outside_production_or_in_demo_mode(): void
    {
        SiteSetting::query()->update(['allow_indexing' => true, 'is_demo' => false]);

        $this->getJson('/api/settings')->assertJsonPath('data.allow_indexing', false); // testing env, not production
        $this->assertFalse(SiteSetting::current()->effectiveAllowIndexing());
    }

    public function test_privacy_policy_version_follows_the_legal_page(): void
    {
        LegalPage::query()->where('slug', 'privacy-policy')->update(['version' => 4]);

        $this->getJson('/api/settings')->assertJsonPath('data.privacy_policy_version', 4);
        $this->getJson('/api/legal-pages/privacy-policy')->assertJsonPath('data.version', 4);
    }

    public function test_missing_settings_row_is_a_404_not_a_crash(): void
    {
        SiteSetting::query()->delete();

        $this->getJson('/api/settings')->assertNotFound();
        $this->getJson('/api/sitemap')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_sitemap_lists_only_canonical_public_paths_sorted_by_path(): void
    {
        $category = $this->category(['slug' => 'gst']);
        $this->service($category, ['slug' => 'reg']);
        $this->service($category, ['slug' => 'off', 'is_active' => false]);
        $this->service($this->category(['slug' => 'dead', 'is_active' => false]), ['slug' => 'x']);
        BlogPost::factory()->create(['slug' => 'live']);
        BlogPost::factory()->draft()->create(['slug' => 'draft']);

        $paths = array_column($this->getJson('/api/sitemap')->assertOk()->json('data'), 'path');

        $this->assertSame([
            '/', '/about', '/blog', '/blog/live', '/contact', '/disclaimer', '/faqs', '/privacy-policy',
            '/services', '/services/gst', '/services/gst/reg', '/terms-and-conditions',
        ], $paths);
    }

    public function test_sitemap_lastmod_reflects_child_changes_and_pagination_limits(): void
    {
        $service = $this->service($this->category(['slug' => 'c']), ['slug' => 's']);
        $this->travel(2)->days();
        $service->steps()->create(['title' => 'New step']);

        $entry = collect($this->getJson('/api/sitemap')->json('data'))->firstWhere('path', '/services/c/s');
        $this->assertSame(now()->utc()->format('Y-m-d\TH:i:s\Z'), $entry['last_modified']);

        $this->getJson('/api/sitemap?per_page=101')->assertStatus(422);
        $this->getJson('/api/sitemap?per_page=3&page=2')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('meta.per_page', 3);
    }

    public function test_sitemap_is_empty_when_disabled(): void
    {
        $this->service();
        SiteSetting::query()->update(['sitemap_enabled' => false]);

        $this->getJson('/api/sitemap')->assertOk()->assertExactJson([
            'data' => [], 'meta' => ['current_page' => 1, 'per_page' => 100, 'total' => 0, 'last_page' => 1],
        ]);
    }
}
