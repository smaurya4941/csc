<?php

namespace Tests\Feature\Public;

use App\Models\Service;
use App\Models\ServiceCategory;
use Database\Seeders\BaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class PublicApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BaselineSeeder::class);
    }

    protected function category(array $attributes = []): ServiceCategory
    {
        return ServiceCategory::factory()->create($attributes);
    }

    protected function service(?ServiceCategory $category = null, array $attributes = []): Service
    {
        return Service::factory()->create(['category_id' => ($category ?? $this->category())->id] + $attributes);
    }

    protected function slugs(array $response): array
    {
        return array_column($response['data'], 'slug');
    }
}
