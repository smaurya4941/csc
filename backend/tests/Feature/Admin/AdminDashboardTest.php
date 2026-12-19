<?php

namespace Tests\Feature\Admin;

use App\Models\BlogPost;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\ServiceCategory;
use Database\Seeders\BaselineSeeder;

class AdminDashboardTest extends AdminTestCase
{
    public function test_dashboard_counts_and_latest_inquiries(): void
    {
        $this->seed(BaselineSeeder::class);
        $category = ServiceCategory::factory()->create();
        $service = Service::factory()->create(['category_id' => $category->id, 'name' => 'GST Registration']);
        Service::factory()->inactive()->create(['category_id' => $category->id]);
        Service::factory()->create(['category_id' => ServiceCategory::factory()->inactive()->create()->id]);
        BlogPost::factory()->create();
        BlogPost::factory()->draft()->create();
        BlogPost::factory()->scheduled()->create();

        foreach (range(1, 7) as $i) {
            Inquiry::factory()->create([
                'full_name' => "Person $i", 'service_id' => $service->id, 'service_name' => 'GST Registration', 'type' => 'service',
                'status' => $i <= 3 ? 'contacted' : 'new', 'created_at' => now()->subMinutes(10 - $i),
            ]);
        }

        $this->login();
        $data = $this->browser('GET', '/api/admin/dashboard')->assertOk()->json('data');

        $this->assertSame(4, $data['new_inquiries']);
        $this->assertSame(7, $data['total_inquiries']);
        $this->assertSame(1, $data['active_services'], 'inactive services and services in inactive categories are excluded');
        $this->assertSame(1, $data['published_blogs'], 'drafts and future posts are excluded');
        $this->assertCount(5, $data['latest_inquiries']);
        $this->assertSame(['Person 7', 'Person 6', 'Person 5', 'Person 4', 'Person 3'], array_column($data['latest_inquiries'], 'full_name'));
        $this->assertEqualsCanonicalizing(
            ['id', 'type', 'full_name', 'mobile', 'service_id', 'service_name', 'status', 'created_at'],
            array_keys($data['latest_inquiries'][0]),
        );
    }

    public function test_an_empty_dashboard_is_valid(): void
    {
        $this->login();

        $this->browser('GET', '/api/admin/dashboard')->assertOk()->assertExactJson(['data' => [
            'new_inquiries' => 0, 'total_inquiries' => 0, 'active_services' => 0, 'published_blogs' => 0, 'latest_inquiries' => [],
        ]]);
    }

    public function test_dashboard_data_is_never_in_public_responses(): void
    {
        Inquiry::factory()->create();

        $this->getJson('/api/admin/dashboard')->assertStatus(401);
        $this->getJson('/api/settings')->assertNotFound();
    }
}
