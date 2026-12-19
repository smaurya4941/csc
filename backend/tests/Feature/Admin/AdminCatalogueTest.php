<?php

namespace Tests\Feature\Admin;

use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Service;
use App\Models\UrlRedirect;

class AdminCatalogueTest extends ManagementTestCase
{
    public function test_category_create_read_update_and_list(): void
    {
        $id = $this->postJson('/api/admin/categories', $this->categoryPayload(['icon_key' => 'receipt', 'is_active' => true]))
            ->assertCreated()
            ->assertJsonPath('data.slug', 'tax-services')
            ->assertJsonPath('data.path', '/services/tax-services')
            ->assertJsonPath('data.is_active', true)
            ->json('data.id');

        $this->getJson("/api/admin/categories/$id")->assertOk()->assertJsonPath('data.name', 'Tax Services');
        $this->patchJson("/api/admin/categories/$id", ['name' => 'Taxes'])->assertOk()->assertJsonPath('data.name', 'Taxes')
            ->assertJsonPath('data.description', 'Tax filing help.');

        $this->getJson('/api/admin/categories?q=tax&is_active=1')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/admin/categories?is_active=0')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_admin_lists_include_inactive_records_that_the_public_api_hides(): void
    {
        $inactive = $this->category(['is_active' => false]);

        $this->getJson('/api/admin/categories')->assertJsonFragment(['id' => $inactive->id]);
        $this->getJson('/api/categories')->assertJsonMissing(['id' => $inactive->id]);
    }

    public function test_category_validation(): void
    {
        $this->postJson('/api/admin/categories', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'slug', 'description']);
        $this->postJson('/api/admin/categories', $this->categoryPayload(['slug' => 'Bad Slug']))->assertJsonValidationErrors('slug');
        $this->postJson('/api/admin/categories', $this->categoryPayload(['icon_key' => 'rocket']))->assertJsonValidationErrors('icon_key');
        $this->postJson('/api/admin/categories', $this->categoryPayload(['image_id' => 999]))->assertJsonValidationErrors('image_id');
        $this->postJson('/api/admin/categories', $this->categoryPayload(['name' => '<script>x</script>']))->assertJsonValidationErrors('name');
        $this->postJson('/api/admin/categories', $this->categoryPayload(['id' => 5, 'created_at' => 'x']))
            ->assertJsonValidationErrors(['id', 'created_at']);
    }

    public function test_reserved_and_duplicate_slugs_are_rejected_with_a_field_error(): void
    {
        $this->category(['slug' => 'taken']);

        $this->postJson('/api/admin/categories', $this->categoryPayload(['slug' => 'taken']))->assertJsonValidationErrors('slug');
        $this->assertDatabaseCount('service_categories', 1);
    }

    public function test_changing_a_category_slug_keeps_old_paths_as_redirects(): void
    {
        $category = $this->category(['slug' => 'old']);
        $service = $this->service($category, ['slug' => 'svc']);

        $this->patchJson("/api/admin/categories/{$category->id}", ['slug' => 'new'])->assertOk()->assertJsonPath('data.path', '/services/new');

        $this->assertDatabaseHas('url_redirects', ['source_path' => '/services/old', 'category_id' => $category->id]);
        $this->assertDatabaseHas('url_redirects', ['source_path' => '/services/old/svc', 'service_id' => $service->id]);
    }

    public function test_category_with_services_or_faqs_cannot_be_deleted(): void
    {
        $withService = $this->category();
        $this->service($withService);
        $withFaq = $this->category();
        Faq::factory()->create(['category_id' => $withFaq->id]);

        $this->deleteJson("/api/admin/categories/{$withService->id}")->assertConflict()->assertJsonPath('code', 'has_dependencies');
        $this->deleteJson("/api/admin/categories/{$withFaq->id}")->assertConflict();

        $empty = $this->category();
        $this->deleteJson("/api/admin/categories/{$empty->id}")->assertNoContent();
        $this->assertModelMissing($empty);
    }

    public function test_service_create_with_collections_and_detail_shape(): void
    {
        $category = $this->category();
        $other = $this->service($category, ['slug' => 'other']);

        $response = $this->postJson('/api/admin/services', $this->servicePayload($category->id, [
            'price_type' => 'starting_from', 'price_amount' => '499.50', 'price_unit' => 'per return',
            'steps' => [['title' => 'Apply', 'description' => 'Fill form', 'sort_order' => 1], ['title' => 'Verify']],
            'required_documents' => [['name' => 'Photo', 'group_name' => 'Individual']],
            'related_services' => [['service_id' => $other->id, 'sort_order' => 1]],
        ]))->assertCreated()
            ->assertJsonPath('data.price_amount', '499.50')
            ->assertJsonPath('data.is_public', false)
            ->assertJsonCount(2, 'data.steps')
            ->assertJsonPath('data.steps.1.sort_order', 1)
            ->assertJsonPath('data.required_documents.0.name', 'Photo')
            ->assertJsonPath('data.related_services.0.service_id', $other->id);

        $this->getJson('/api/admin/services/'.$response->json('data.id'))->assertOk()->assertJsonPath('data.category.slug', $category->slug);
    }

    public function test_price_rules_are_validated_after_merging(): void
    {
        $category = $this->category();

        $this->postJson('/api/admin/services', $this->servicePayload($category->id, ['price_type' => 'fixed']))
            ->assertJsonValidationErrors('price_amount');
        $this->postJson('/api/admin/services', $this->servicePayload($category->id, ['price_type' => 'contact_us', 'price_amount' => '10']))
            ->assertJsonValidationErrors('price_type');
        $this->postJson('/api/admin/services', $this->servicePayload($category->id, ['price_type' => 'fixed', 'price_amount' => '-1']))
            ->assertJsonValidationErrors('price_amount');

        $service = $this->service($category, ['slug' => 'priced'])->fresh();
        $service->forceFill(['price_type' => 'fixed', 'price_amount' => '100.00', 'price_unit' => 'each'])->save();

        // Switching to contact-us clears amount and unit instead of failing on stale stored values.
        $this->patchJson("/api/admin/services/{$service->id}", ['price_type' => 'contact_us'])->assertOk()
            ->assertJsonPath('data.price_amount', null)->assertJsonPath('data.price_unit', null);
        // Moving back to a priced type needs an amount.
        $this->patchJson("/api/admin/services/{$service->id}", ['price_type' => 'fixed'])->assertJsonValidationErrors('price_amount');
    }

    public function test_service_update_preserves_omitted_collections_and_replaces_supplied_ones(): void
    {
        $category = $this->category();
        $id = $this->postJson('/api/admin/services', $this->servicePayload($category->id, [
            'steps' => [['title' => 'One'], ['title' => 'Two'], ['title' => 'Three']],
        ]))->json('data.id');

        $this->patchJson("/api/admin/services/$id", ['name' => 'Renamed'])->assertOk()->assertJsonCount(3, 'data.steps');

        $steps = $this->getJson("/api/admin/services/$id")->json('data.steps');
        $this->patchJson("/api/admin/services/$id", ['steps' => [
            ['id' => $steps[0]['id'], 'title' => 'One edited'], ['title' => 'Brand new'],
        ]])->assertOk()->assertJsonCount(2, 'data.steps')->assertJsonPath('data.steps.0.id', $steps[0]['id'])
            ->assertJsonPath('data.steps.0.title', 'One edited')->assertJsonPath('data.steps.1.title', 'Brand new');

        $this->assertDatabaseMissing('service_steps', ['id' => $steps[1]['id']]);
        $this->patchJson("/api/admin/services/$id", ['steps' => []])->assertOk()->assertJsonCount(0, 'data.steps');
    }

    public function test_unowned_or_duplicate_child_ids_roll_back_the_whole_update(): void
    {
        $category = $this->category();
        $a = $this->postJson('/api/admin/services', $this->servicePayload($category->id, ['steps' => [['title' => 'A1']]]))->json('data');
        $b = $this->postJson('/api/admin/services', $this->servicePayload($category->id, ['slug' => 'second', 'name' => 'Second', 'steps' => [['title' => 'B1']]]))->json('data');

        $this->patchJson("/api/admin/services/{$a['id']}", ['name' => 'Changed', 'steps' => [['id' => $b['steps'][0]['id'], 'title' => 'steal']]])
            ->assertUnprocessable()->assertJsonValidationErrors('steps.0.id');
        $this->patchJson("/api/admin/services/{$a['id']}", ['steps' => [['id' => $a['steps'][0]['id'], 'title' => 'x'], ['id' => $a['steps'][0]['id'], 'title' => 'y']]])
            ->assertUnprocessable();

        $this->assertSame('GST Filing', Service::find($a['id'])->name);
        $this->assertDatabaseHas('service_steps', ['id' => $b['steps'][0]['id'], 'title' => 'B1']);
    }

    public function test_failed_slug_change_rolls_back_collections(): void
    {
        $category = $this->category();
        $this->service($category, ['slug' => 'taken']);
        $id = $this->postJson('/api/admin/services', $this->servicePayload($category->id, ['steps' => [['title' => 'Keep']]]))->json('data.id');

        $this->patchJson("/api/admin/services/$id", ['slug' => 'taken', 'steps' => []])->assertJsonValidationErrors('slug');
        $this->assertDatabaseHas('service_steps', ['service_id' => $id, 'title' => 'Keep']);
    }

    public function test_related_services_exclude_self_and_duplicates(): void
    {
        $category = $this->category();
        $service = $this->service($category);
        $other = $this->service($category, ['slug' => 'o2']);

        $this->patchJson("/api/admin/services/{$service->id}", ['related_services' => [['service_id' => $service->id]]])
            ->assertJsonValidationErrors('related_services.0.service_id');
        $this->patchJson("/api/admin/services/{$service->id}", ['related_services' => [['service_id' => $other->id], ['service_id' => $other->id]]])
            ->assertUnprocessable();
        $this->patchJson("/api/admin/services/{$service->id}", ['related_services' => [['service_id' => 9999]]])->assertUnprocessable();
    }

    public function test_service_slug_and_category_changes_create_aliases(): void
    {
        $from = $this->category(['slug' => 'from']);
        $to = $this->category(['slug' => 'to']);
        $service = $this->service($from, ['slug' => 'svc']);

        $this->patchJson("/api/admin/services/{$service->id}", ['category_id' => $to->id, 'slug' => 'renamed'])
            ->assertOk()->assertJsonPath('data.path', '/services/to/renamed');

        $this->assertDatabaseHas('url_redirects', ['source_path' => '/services/from/svc', 'service_id' => $service->id]);
        $this->assertSame(1, UrlRedirect::count());
    }

    public function test_deactivating_a_service_hides_it_publicly_but_not_in_admin(): void
    {
        $category = $this->category(['is_active' => true]);
        $service = $this->service($category, ['is_active' => true]);
        $this->getJson("/api/categories/{$category->slug}/services/{$service->slug}")->assertOk();

        $this->patchJson("/api/admin/services/{$service->id}", ['is_active' => false])->assertOk()->assertJsonPath('data.is_public', false);

        $this->getJson("/api/categories/{$category->slug}/services/{$service->slug}")->assertNotFound();
        $this->getJson("/api/admin/services/{$service->id}")->assertOk();
    }

    public function test_services_with_inquiries_cannot_be_deleted(): void
    {
        $service = $this->service();
        Inquiry::factory()->create(['service_id' => $service->id, 'service_name' => $service->name, 'type' => 'service']);

        $this->deleteJson("/api/admin/services/{$service->id}")->assertConflict()->assertJsonPath('code', 'has_dependencies');

        $free = $this->service(null, ['slug' => 'free']);
        $this->deleteJson("/api/admin/services/{$free->id}")->assertNoContent();
    }

    public function test_service_list_filters(): void
    {
        $a = $this->category();
        $b = $this->category();
        $this->service($a, ['name' => 'Alpha Pass', 'slug' => 'alpha', 'is_featured' => true]);
        $this->service($b, ['name' => 'Beta Pass', 'slug' => 'beta', 'is_active' => true]);

        $this->getJson('/api/admin/services?q=alpha')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/admin/services?category_id={$b->id}")->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/services?is_featured=1')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/services?q=%25')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/admin/services?per_page=51')->assertUnprocessable();
        $this->getJson('/api/admin/services?page=99')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_unknown_ids_return_404_and_non_numeric_ids_do_not_match(): void
    {
        $this->getJson('/api/admin/services/9999')->assertNotFound();
        $this->getJson('/api/admin/services/abc')->assertNotFound();
        $this->patchJson('/api/admin/categories/9999', ['name' => 'x'])->assertNotFound();
    }
}
