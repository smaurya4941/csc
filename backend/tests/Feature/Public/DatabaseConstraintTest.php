<?php

namespace Tests\Feature\Public;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Service;
use App\Support\SchemaChecks;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Proves the database itself rejects invalid rows (MySQL/MariaDB only). */
class DatabaseConstraintTest extends PublicApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! SchemaChecks::supported()) {
            $this->markTestSkipped('CHECK constraints are only created on MySQL-family databases.');
        }
    }

    private function rejected(callable $statement): void
    {
        try {
            $statement();
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('The database accepted an invalid row.');
    }

    public function test_price_shape_is_enforced(): void
    {
        $category = $this->category();

        $this->rejected(fn () => $this->service($category, ['price_type' => 'contact_us', 'price_amount' => 10]));
        $this->rejected(fn () => $this->service($category, ['price_type' => 'fixed', 'price_amount' => null]));
        $this->rejected(fn () => $this->service($category, ['price_type' => 'fixed', 'price_amount' => -1]));
        $this->rejected(fn () => $this->service($category, ['price_type' => 'bogus']));
    }

    public function test_slug_uniqueness_is_per_category(): void
    {
        $a = $this->category();
        $this->service($a, ['slug' => 'same']);
        $this->service($this->category(), ['slug' => 'same']);

        $this->rejected(fn () => $this->service($a, ['slug' => 'same']));
    }

    public function test_faq_cannot_target_both_a_category_and_a_service(): void
    {
        $service = $this->service();

        $this->rejected(fn () => Faq::factory()->create(['category_id' => $service->category_id, 'service_id' => $service->id]));
    }

    public function test_related_service_cannot_point_at_itself(): void
    {
        $service = $this->service();

        $this->rejected(fn () => DB::table('related_services')->insert(['service_id' => $service->id, 'related_service_id' => $service->id]));
    }

    public function test_published_posts_need_a_date_and_status_is_restricted(): void
    {
        $this->rejected(fn () => BlogPost::factory()->create(['status' => 'published', 'published_at' => null]));
        $this->rejected(fn () => BlogPost::factory()->create(['status' => 'archived']));
    }

    public function test_singleton_and_legal_slug_constraints(): void
    {
        $row = (array) DB::table('site_settings')->where('id', 1)->first();
        $this->rejected(fn () => DB::table('site_settings')->insert(['id' => 2] + $row));
        $this->rejected(fn () => DB::table('legal_pages')->insert(['slug' => 'cookies', 'title' => 'x', 'content' => 'x', 'version' => 1]));
    }

    public function test_redirect_needs_exactly_one_target(): void
    {
        $service = $this->service();

        $this->rejected(fn () => DB::table('url_redirects')->insert(['source_path' => '/none']));
        $this->rejected(fn () => DB::table('url_redirects')->insert(['source_path' => '/two', 'service_id' => $service->id, 'category_id' => $service->category_id]));
    }

    public function test_referenced_rows_are_protected_and_owned_rows_cascade(): void
    {
        $service = $this->service();
        $service->steps()->create(['title' => 'Step']);

        $this->rejected(fn () => $service->category()->delete()); // restrict

        $service->delete();
        $this->assertSame(0, DB::table('service_steps')->count());
        $this->assertSame(0, Service::query()->count());
    }

    public function test_inquiry_integrity_is_enforced(): void
    {
        $service = $this->service();
        $row = [
            'submission_token' => '11111111-1111-4111-8111-111111111111', 'type' => 'service', 'full_name' => 'A B',
            'mobile' => '+919876543210', 'service_id' => $service->id, 'service_name' => $service->name,
            'source_path' => '/x', 'consent_at' => now(), 'privacy_policy_version' => 1, 'status' => 'new',
            'status_changed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ];
        $insert = fn (array $o) => fn () => DB::table('inquiries')->insert($o + $row);

        $this->rejected($insert(['status' => 'archived']));
        $this->rejected($insert(['type' => 'other']));
        $this->rejected($insert(['mobile' => '9876543210']));
        $this->rejected($insert(['service_id' => null]));
        $this->rejected($insert(['type' => 'general', 'message' => null, 'service_id' => null, 'service_name' => null]));

        DB::table('inquiries')->insert($row);
        $this->rejected($insert(['full_name' => 'Duplicate token']));
        $this->rejected(fn () => $service->delete()); // inquiries restrict service removal
        $this->assertSame(1, DB::table('inquiries')->count());
    }
}
