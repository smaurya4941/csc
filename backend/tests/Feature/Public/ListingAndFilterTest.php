<?php

namespace Tests\Feature\Public;

use App\Models\Faq;
use Illuminate\Support\Facades\DB;

class ListingAndFilterTest extends PublicApiTestCase
{
    public function test_services_order_by_category_then_service_order(): void
    {
        $second = $this->category(['slug' => 'second', 'sort_order' => 2]);
        $first = $this->category(['slug' => 'first', 'sort_order' => 1]);
        $this->service($second, ['slug' => 's2-a', 'sort_order' => 1]);
        $this->service($first, ['slug' => 'f-b', 'sort_order' => 2]);
        $this->service($first, ['slug' => 'f-a', 'sort_order' => 1]);

        $this->assertSame(['f-a', 'f-b', 's2-a'], $this->slugs($this->getJson('/api/services')->json()));
        $this->assertSame(['first', 'second'], $this->slugs($this->getJson('/api/categories')->json()));
    }

    public function test_pagination_meta_and_out_of_range_page(): void
    {
        $category = $this->category();
        foreach (range(1, 5) as $i) {
            $this->service($category, ['sort_order' => $i]);
        }

        $this->getJson('/api/services?per_page=2&page=3')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta', ['current_page' => 3, 'per_page' => 2, 'total' => 5, 'last_page' => 3]);

        $this->getJson('/api/services?per_page=2&page=9')->assertOk()
            ->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 5);

        $this->assertSame(['data', 'meta'], array_keys($this->getJson('/api/services')->json()));
    }

    public function test_empty_collection_has_last_page_one(): void
    {
        $this->getJson('/api/categories')->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 0, 'last_page' => 1],
        ]);
    }

    public function test_invalid_query_values_are_rejected(): void
    {
        foreach (['per_page=0', 'per_page=51', 'per_page=abc', 'page=0', 'page=-1', 'featured=maybe', 'q=', 'category=Bad%20Slug'] as $query) {
            $this->getJson("/api/services?$query")->assertStatus(422);
        }
        $this->getJson('/api/services?q='.str_repeat('a', 101))->assertStatus(422);
        $this->getJson('/api/categories?featured=2')->assertStatus(422);
    }

    public function test_featured_filter_accepts_true_and_false(): void
    {
        $category = $this->category(['slug' => 'feat', 'is_featured' => true]);
        $this->category(['slug' => 'plain', 'is_featured' => false]);
        $this->service($category, ['slug' => 'star', 'is_featured' => true]);
        $this->service($category, ['slug' => 'plain-svc', 'is_featured' => false]);

        $this->assertSame(['star'], $this->slugs($this->getJson('/api/services?featured=true')->json()));
        $this->assertSame(['plain-svc'], $this->slugs($this->getJson('/api/services?featured=false')->json()));
        $this->assertSame(['plain-svc'], $this->slugs($this->getJson('/api/services?featured=0')->json()));
        $this->assertSame(['feat'], $this->slugs($this->getJson('/api/categories?featured=true')->json()));
        $this->assertSame(['plain'], $this->slugs($this->getJson('/api/categories?featured=false')->json()));
    }

    public function test_service_search_filters_combine_and_escape_wildcards(): void
    {
        $gst = $this->category(['slug' => 'gst']);
        $other = $this->category(['slug' => 'other']);
        $this->service($gst, ['slug' => 'reg', 'name' => 'GST Registration']);
        $this->service($other, ['slug' => 'reg2', 'name' => 'Shop Registration']);
        $this->service($gst, ['slug' => 'pct', 'name' => '100% Support']);

        $this->assertSame(['reg', 'reg2'], $this->slugs($this->getJson('/api/services?q=registration')->json()));
        $this->assertSame(['reg'], $this->slugs($this->getJson('/api/services?q=registration&category=gst')->json()));
        $this->assertSame(['pct'], $this->slugs($this->getJson('/api/services?q=%25')->json()));
        $this->assertSame([], $this->slugs($this->getJson('/api/services?q=_')->json()));
    }

    public function test_prices_serialise_for_every_price_type(): void
    {
        $category = $this->category(['slug' => 'c']);
        $this->service($category, ['slug' => 'fixed', 'sort_order' => 1, 'price_type' => 'fixed', 'price_amount' => 499, 'price_unit' => 'per return', 'price_note' => 'Note']);
        $this->service($category, ['slug' => 'from', 'sort_order' => 2, 'price_type' => 'starting_from', 'price_amount' => '999.5']);
        $this->service($category, ['slug' => 'ask', 'sort_order' => 3]);

        $prices = collect($this->getJson('/api/services')->json('data'))->pluck('price', 'slug');

        $this->assertSame(['type' => 'fixed', 'amount' => '499.00', 'currency' => 'INR', 'unit' => 'per return', 'note' => 'Note'], $prices['fixed']);
        $this->assertSame('999.50', $prices['from']['amount']);
        $this->assertSame(['type' => 'contact_us', 'amount' => null, 'currency' => 'INR', 'unit' => null, 'note' => null], $prices['ask']);
    }

    public function test_faq_filters(): void
    {
        $gst = $this->category(['slug' => 'gst']);
        $other = $this->category(['slug' => 'other']);
        $svc = $this->service($gst);
        $inactiveSvc = $this->service($gst, ['is_active' => false]);

        Faq::factory()->create(['question' => 'General', 'sort_order' => 1]);
        Faq::factory()->create(['question' => 'Direct', 'category_id' => $gst->id, 'sort_order' => 2]);
        Faq::factory()->create(['question' => 'Derived', 'service_id' => $svc->id, 'sort_order' => 3]);
        Faq::factory()->create(['question' => 'Elsewhere', 'category_id' => $other->id, 'sort_order' => 4]);
        Faq::factory()->create(['question' => 'Off', 'is_active' => false]);
        Faq::factory()->create(['question' => 'Hidden svc', 'service_id' => $inactiveSvc->id]);

        $questions = fn (string $q) => array_column($this->getJson("/api/faqs$q")->assertOk()->json('data'), 'question');

        $this->assertSame(['General', 'Direct', 'Derived', 'Elsewhere'], $questions(''));
        $this->assertSame(['General'], $questions('?group=general'));
        $this->assertSame(['Direct', 'Derived'], $questions('?category=gst'));
        $this->assertSame(['Derived'], $questions("?service_id={$svc->id}"));

        $derived = $this->getJson('/api/faqs?category=gst')->json('data.1');
        $this->assertSame('gst', $derived['category']['slug']);
        $this->assertSame($svc->id, $derived['service']['id']);
    }

    public function test_faq_filter_errors(): void
    {
        $this->getJson('/api/faqs?group=general&category=x')->assertStatus(422);
        $this->getJson('/api/faqs?group=general&service_id=1')->assertStatus(422);
        $this->getJson('/api/faqs?category=a&service_id=1')->assertStatus(422);
        $this->getJson('/api/faqs?group=other')->assertStatus(422);
        $this->getJson('/api/faqs?category=missing')->assertNotFound();
        $this->getJson('/api/faqs?service_id=999')->assertNotFound();

        $off = $this->service(null, ['is_active' => false]);
        $this->getJson("/api/faqs?service_id={$off->id}")->assertNotFound();
    }

    public function test_list_endpoints_run_a_constant_number_of_queries(): void
    {
        $category = $this->category();
        foreach (range(1, 12) as $i) {
            $service = $this->service($category);
            Faq::factory()->create(['service_id' => $service->id]);
        }

        $count = function (string $url): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson($url)->assertOk();

            return count(DB::getQueryLog());
        };

        // preventLazyLoading is on in tests, so any N+1 would already have thrown.
        $this->assertLessThanOrEqual(5, $count('/api/services?per_page=50'));
        $this->assertLessThanOrEqual(6, $count('/api/faqs?per_page=50'));
    }
}
