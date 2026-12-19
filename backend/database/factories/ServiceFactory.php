<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        $name = 'Service '.fake()->unique()->numerify('####');

        return [
            'category_id' => ServiceCategory::factory(),
            'name' => $name,
            'slug' => str($name)->slug()->toString(),
            'short_description' => 'Dummy short description.',
            'description' => 'Dummy long description.',
            'price_type' => Service::PRICE_CONTACT_US,
            'sort_order' => 0,
            'is_active' => true,
            'is_featured' => false,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function priced(string $type = Service::PRICE_STARTING_FROM, string $amount = '999.00', ?string $unit = null): static
    {
        return $this->state(['price_type' => $type, 'price_amount' => $amount, 'price_unit' => $unit]);
    }
}
