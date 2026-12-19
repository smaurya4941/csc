<?php

namespace Tests\Feature\Admin;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\BaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ManagementTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BaselineSeeder::class);
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin, 'sanctum');
    }

    protected function category(array $attributes = []): ServiceCategory
    {
        return ServiceCategory::factory()->create($attributes);
    }

    protected function service(?ServiceCategory $category = null, array $attributes = []): Service
    {
        return Service::factory()->create(['category_id' => ($category ?? $this->category())->id] + $attributes);
    }

    protected function categoryPayload(array $overrides = []): array
    {
        return $overrides + ['name' => 'Tax Services', 'slug' => 'tax-services', 'description' => 'Tax filing help.'];
    }

    protected function servicePayload(int $categoryId, array $overrides = []): array
    {
        return $overrides + [
            'category_id' => $categoryId, 'name' => 'GST Filing', 'slug' => 'gst-filing',
            'short_description' => 'File GST returns.', 'description' => 'Full description.', 'price_type' => 'contact_us',
        ];
    }
}
