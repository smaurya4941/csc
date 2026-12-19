<?php

namespace Tests\Feature\Public;

use App\Models\BlogPost;
use App\Models\Service;
use App\Models\UrlRedirect;
use App\Services\Catalogue\CatalogueSlugManager;
use App\Services\Catalogue\PathRegistry;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;

class RedirectAndSlugManagerTest extends PublicApiTestCase
{
    private function manager(): CatalogueSlugManager
    {
        return app(CatalogueSlugManager::class);
    }

    private function resolve(string $path): TestResponse
    {
        return $this->getJson('/api/redirects?path='.urlencode($path));
    }

    public function test_service_slug_change_keeps_the_old_path_working(): void
    {
        $service = $this->service($this->category(['slug' => 'c']), ['slug' => 'old']);

        $this->manager()->saveService($service, ['slug' => 'new']);

        $this->resolve('/services/c/old')->assertOk()->assertExactJson(['data' => ['path' => '/services/c/new']]);
        $this->getJson('/api/categories/c/services/new')->assertOk();
        $this->getJson('/api/categories/c/services/old')->assertNotFound();
    }

    public function test_repeated_edits_resolve_directly_without_chains(): void
    {
        $service = $this->service($this->category(['slug' => 'c']), ['slug' => 'v1']);
        $this->manager()->saveService($service, ['slug' => 'v2']);
        $this->manager()->saveService($service->fresh(), ['slug' => 'v3']);

        $this->resolve('/services/c/v1')->assertJsonPath('data.path', '/services/c/v3');
        $this->resolve('/services/c/v2')->assertJsonPath('data.path', '/services/c/v3');
        $this->assertSame(2, UrlRedirect::query()->where('service_id', $service->id)->count());
    }

    public function test_category_slug_change_preserves_category_and_all_service_paths(): void
    {
        $category = $this->category(['slug' => 'old-cat']);
        $a = $this->service($category, ['slug' => 'a']);
        $this->service($category, ['slug' => 'b']);

        $this->manager()->saveCategory($category, ['slug' => 'new-cat']);

        $this->resolve('/services/old-cat')->assertJsonPath('data.path', '/services/new-cat');
        $this->resolve('/services/old-cat/a')->assertJsonPath('data.path', '/services/new-cat/a');
        $this->resolve('/services/old-cat/b')->assertJsonPath('data.path', '/services/new-cat/b');
        $this->assertSame('/services/new-cat/a', $a->fresh()->load('category')->path());
    }

    public function test_reassigning_a_service_to_another_category_keeps_the_old_path(): void
    {
        $from = $this->category(['slug' => 'from']);
        $to = $this->category(['slug' => 'to']);
        $service = $this->service($from, ['slug' => 'svc']);

        $this->manager()->saveService($service, ['category_id' => $to->id]);

        $this->resolve('/services/from/svc')->assertJsonPath('data.path', '/services/to/svc');
    }

    public function test_blog_slug_change_creates_an_alias(): void
    {
        $post = BlogPost::factory()->create(['slug' => 'before']);

        $this->manager()->saveBlog($post, ['slug' => 'after']);

        $this->resolve('/blog/before')->assertJsonPath('data.path', '/blog/after');
    }

    public function test_path_normalisation_is_applied_to_lookups(): void
    {
        $service = $this->service($this->category(['slug' => 'c']), ['slug' => 'old']);
        $this->manager()->saveService($service, ['slug' => 'new']);

        $this->resolve('/Services/C/Old/?utm=1#x')->assertOk()->assertJsonPath('data.path', '/services/c/new');
    }

    public function test_aliases_to_hidden_or_deleted_targets_return_404(): void
    {
        $service = $this->service($this->category(['slug' => 'c']), ['slug' => 'old']);
        $this->manager()->saveService($service, ['slug' => 'new']);

        $service->update(['is_active' => false]);
        $this->resolve('/services/c/old')->assertNotFound();

        $service->update(['is_active' => true]);
        $this->resolve('/services/c/old')->assertOk();

        $service->delete();
        $this->assertSame(0, UrlRedirect::query()->count(), 'aliases cascade with their target');
        $this->resolve('/services/c/old')->assertNotFound();
    }

    public function test_draft_post_alias_is_not_resolved(): void
    {
        $post = BlogPost::factory()->create(['slug' => 'before']);
        $this->manager()->saveBlog($post, ['slug' => 'after']);
        $post->update(['status' => 'draft', 'published_at' => null]);

        $this->resolve('/blog/before')->assertNotFound();
    }

    public function test_redirect_query_validation(): void
    {
        foreach (['', 'relative', '//evil.example/x', 'https://evil.example', '/a b', '/../etc', '/a\\b', '/%2e%2e/x'] as $bad) {
            $this->getJson('/api/redirects?path='.urlencode($bad))->assertStatus(422);
        }
        $this->getJson('/api/redirects')->assertStatus(422);
        $this->getJson('/api/redirects?path='.urlencode('/'.str_repeat('a', 400)))->assertStatus(422);
    }

    public function test_a_path_held_by_another_entity_or_alias_is_rejected(): void
    {
        $category = $this->category(['slug' => 'c']);
        $one = $this->service($category, ['slug' => 'one']);
        $two = $this->service($category, ['slug' => 'two']);
        $this->manager()->saveService($one, ['slug' => 'one-renamed']);

        // Canonical collision.
        $this->assertSlugRejected(fn () => $this->manager()->saveService($two, ['slug' => 'one-renamed']));
        // A historical alias is still reserved for its owner.
        $this->assertSlugRejected(fn () => $this->manager()->saveService($two, ['slug' => 'one']));
        // Creation also checks aliases.
        $new = new Service(['category_id' => $category->id, 'name' => 'N', 'short_description' => 's', 'description' => 'd']);
        $this->assertSlugRejected(fn () => $this->manager()->saveService($new, ['slug' => 'one']));
        // Category slug onto an existing category.
        $other = $this->category(['slug' => 'other']);
        $this->assertSlugRejected(fn () => $this->manager()->saveCategory($other, ['slug' => 'c']));
        // Blog colliding with an alias.
        $post = BlogPost::factory()->create(['slug' => 'p']);
        $this->manager()->saveBlog($post, ['slug' => 'p2']);
        $this->assertSlugRejected(fn () => $this->manager()->saveBlog(BlogPost::factory()->make(), ['slug' => 'p']));

        $this->assertSame('two', $two->fresh()->slug, 'failed change left the row untouched');
    }

    public function test_category_slug_change_is_blocked_when_a_service_alias_would_collide(): void
    {
        $category = $this->category(['slug' => 'c']);
        $svc = $this->service($category, ['slug' => 'x']);
        // Someone else's alias occupies /services/new-cat/x.
        $elsewhere = $this->service($this->category(['slug' => 'e']), ['slug' => 'y']);
        UrlRedirect::query()->create(['source_path' => '/services/new-cat/x', 'service_id' => $elsewhere->id]);

        $this->assertSlugRejected(fn () => $this->manager()->saveCategory($category, ['slug' => 'new-cat']));
        $this->assertSame('c', $category->fresh()->slug);
        $this->assertSame('x', $svc->fresh()->slug);
    }

    public function test_reverting_a_slug_releases_its_own_alias(): void
    {
        $service = $this->service($this->category(['slug' => 'c']), ['slug' => 'a']);
        $this->manager()->saveService($service, ['slug' => 'b']);
        $this->manager()->saveService($service->fresh(), ['slug' => 'a']);

        $this->getJson('/api/categories/c/services/a')->assertOk();
        $this->assertNull(UrlRedirect::query()->where('source_path', '/services/c/a')->first());
        $this->resolve('/services/c/b')->assertJsonPath('data.path', '/services/c/a');
    }

    public function test_fixed_and_legal_paths_cannot_be_claimed(): void
    {
        $post = BlogPost::factory()->create(['slug' => 'p']);
        $registry = app(PathRegistry::class);

        foreach (['/', '/services', '/about', '/contact', '/blog', '/faqs', '/privacy-policy', '/terms-and-conditions', '/disclaimer'] as $path) {
            $this->assertTrue($registry->isTaken($path, $post), $path);
        }
        $this->assertFalse($registry->isTaken('/blog/free', $post));
    }

    private function assertSlugRejected(callable $change): void
    {
        try {
            $change();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('slug', $e->errors());

            return;
        }

        $this->fail('Expected the slug change to be rejected.');
    }
}
