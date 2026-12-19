<?php

namespace Tests\Feature\Public;

class HttpBehaviourTest extends PublicApiTestCase
{
    public function test_public_responses_are_cacheable_and_support_conditional_requests(): void
    {
        config(['prachaar.public_api.cache_seconds' => 60]);
        $this->category(['slug' => 'c']);

        $first = $this->getJson('/api/categories')->assertOk();
        $this->assertStringContainsString('public', $first->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=60', $first->headers->get('Cache-Control'));
        $etag = $first->headers->get('ETag');
        $this->assertNotEmpty($etag);

        $this->getJson('/api/categories', ['If-None-Match' => $etag])->assertStatus(304);

        $this->category(['slug' => 'd']);
        $this->getJson('/api/categories', ['If-None-Match' => $etag])->assertOk();
    }

    public function test_errors_are_not_cacheable_and_caching_can_be_disabled(): void
    {
        $this->assertStringNotContainsString('public', (string) $this->getJson('/api/categories/missing')->assertNotFound()->headers->get('Cache-Control'));

        config(['prachaar.public_api.cache_seconds' => 0]);
        $this->assertStringContainsString('no-store', $this->getJson('/api/categories')->headers->get('Cache-Control'));
    }

    public function test_public_reads_are_throttled_with_a_generic_json_429(): void
    {
        config(['prachaar.public_api.rate_limit' => 2]);

        $this->getJson('/api/categories')->assertOk();
        $this->getJson('/api/categories')->assertOk();
        $this->getJson('/api/categories')->assertStatus(429)->assertExactJson(['message' => 'Too many requests. Please try again shortly.']);
    }

    public function test_public_api_is_read_only(): void
    {
        $this->postJson('/api/categories', [])->assertStatus(405)->assertExactJson(['message' => 'Method not allowed.']);
        $this->deleteJson('/api/settings')->assertStatus(405);
    }

    public function test_public_reads_work_without_cookies_or_csrf(): void
    {
        $this->getJson('/api/settings')->assertOk();
    }
}
