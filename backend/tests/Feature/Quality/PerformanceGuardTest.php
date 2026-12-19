<?php

namespace Tests\Feature\Quality;

use App\Models\BlogPost;
use App\Models\Faq;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Public\PublicApiTestCase;

/** Phase 11: query counts must not grow with data volume (N+1 guard) and caching must hold. */
class PerformanceGuardTest extends PublicApiTestCase
{
    /** @return array<string, int> endpoint => query count */
    private function countQueries(array $uris): array
    {
        $counts = [];
        foreach ($uris as $uri) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson($uri)->assertOk();
            $counts[$uri] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        return $counts;
    }

    public function test_public_endpoints_use_a_constant_number_of_queries(): void
    {
        $category = $this->category(['slug' => 'gst']);
        $service = $this->service($category, ['slug' => 'gst-registration']);
        BlogPost::factory()->create(['slug' => 'first-post']);
        Faq::factory()->create();

        $uris = [
            '/api/settings', '/api/categories', '/api/services', '/api/faqs', '/api/blogs',
            '/api/sitemap', '/api/legal-pages/privacy-policy',
            '/api/categories/gst', '/api/blogs/first-post', '/api/categories/gst/services/gst-registration',
            '/api/services?q=a&per_page=50',
        ];
        $before = $this->countQueries($uris);

        // Grow the data ~10x, including relations the detail pages render.
        $categories = collect(range(1, 9))->map(fn () => $this->category());
        foreach ($categories as $c) {
            foreach (range(1, 3) as $_) {
                $this->service($c);
            }
        }
        Faq::factory()->count(15)->create();
        BlogPost::factory()->count(12)->create();
        $this->assertNotNull($service);

        $after = $this->countQueries($uris);

        foreach ($uris as $uri) {
            $this->assertLessThanOrEqual($before[$uri], $after[$uri], "$uri issues more queries as data grows ({$before[$uri]} → {$after[$uri]})");
            $this->assertLessThanOrEqual(10, $after[$uri], "$uri exceeds its query budget");
        }
    }

    public function test_public_responses_are_cacheable_and_revalidate_with_etag(): void
    {
        config(['prachaar.public_api.cache_seconds' => 60]);
        $first = $this->getJson('/api/services')->assertOk();
        $this->assertStringContainsString('max-age=60', $first->headers->get('Cache-Control'));

        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);
        $this->getJson('/api/services', ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_list_endpoints_cap_page_size(): void
    {
        foreach (['/api/services', '/api/blogs', '/api/faqs', '/api/categories'] as $uri) {
            $this->getJson($uri.'?per_page=51')->assertStatus(422);
        }
    }

    public function test_public_reads_are_throttled_per_ip_but_trusted_server_ips_are_exempt(): void
    {
        config(['prachaar.public_api.rate_limit' => 3, 'prachaar.public_api.unthrottled_ips' => []]);

        foreach (range(1, 3) as $_) {
            $this->getJson('/api/settings')->assertOk();
        }
        $this->getJson('/api/settings')->assertStatus(429)->assertJson(['message' => 'Too many requests. Please try again shortly.']);

        // The exemption is by exact IP only: another address is still throttled.
        app(RateLimiter::class)->clear('');
        config(['prachaar.public_api.unthrottled_ips' => ['10.9.8.7']]);
        foreach (range(1, 6) as $_) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.9.8.7'])->getJson('/api/settings')->assertOk();
        }
        foreach (range(1, 3) as $_) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.9.8.8'])->getJson('/api/settings')->assertOk();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.8.8'])->getJson('/api/settings')->assertStatus(429);
    }

    public function test_the_exemption_never_applies_to_inquiry_submissions(): void
    {
        config(['prachaar.public_api.unthrottled_ips' => ['127.0.0.1'], 'prachaar.inquiries.per_minute' => 2, 'prachaar.inquiries.per_hour' => 100]);

        $codes = collect(range(1, 4))->map(fn () => $this->postJson('/api/inquiries', [])->getStatusCode());
        $this->assertContains(429, $codes->all(), 'inquiry limiter must still apply to exempt IPs');
    }
}
