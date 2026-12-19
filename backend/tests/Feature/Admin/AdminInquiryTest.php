<?php

namespace Tests\Feature\Admin;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Support\Carbon;

class AdminInquiryTest extends ManagementTestCase
{
    private function inquiry(array $attributes = []): Inquiry
    {
        return Inquiry::factory()->create($attributes);
    }

    public function test_list_is_newest_first_with_summary_shape_and_no_token(): void
    {
        $old = $this->inquiry(['created_at' => now()->subDay()]);
        $new = $this->inquiry();

        $response = $this->getJson('/api/admin/inquiries')->assertOk();
        $this->assertSame([$new->id, $old->id], array_column($response->json('data'), 'id'));
        $this->assertArrayNotHasKey('submission_token', $response->json('data.0'));
        $this->assertArrayNotHasKey('email', $response->json('data.0'));
    }

    public function test_detail_has_full_fields_but_never_the_token(): void
    {
        $inquiry = $this->inquiry(['email' => 'a@example.test', 'city' => 'Pune']);

        $response = $this->getJson("/api/admin/inquiries/{$inquiry->id}")->assertOk()
            ->assertJsonPath('data.email', 'a@example.test')->assertJsonPath('data.city', 'Pune')
            ->assertJsonStructure(['data' => ['source_path', 'consent_at', 'privacy_policy_version', 'status_changed_at', 'updated_at']]);
        $this->assertStringNotContainsString($inquiry->submission_token, $response->getContent());
        $this->getJson('/api/admin/inquiries/9999')->assertNotFound();
    }

    public function test_filters(): void
    {
        $service = $this->service();
        $this->inquiry(['full_name' => 'Asha Verma', 'mobile' => '+919876500001', 'status' => 'new']);
        $this->inquiry(['full_name' => 'Ravi Kumar', 'mobile' => '+919876500002', 'status' => 'contacted',
            'type' => 'service', 'service_id' => $service->id, 'service_name' => $service->name]);

        $this->getJson('/api/admin/inquiries?q=asha')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/inquiries?q=VERMA')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/inquiries?q=%2B919876500002')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/inquiries?q=9876500002')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/inquiries?q=987650')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/admin/inquiries?q=%25')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/admin/inquiries?status=contacted')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/admin/inquiries?service_id={$service->id}")->assertJsonPath('meta.total', 1);
        $this->getJson('/api/admin/inquiries?status=bogus')->assertUnprocessable();
    }

    public function test_date_filters_use_india_calendar_days_inclusively(): void
    {
        // 2026-03-10 20:00 UTC is 2026-03-11 01:30 in Asia/Kolkata.
        $late = $this->inquiry(['created_at' => Carbon::parse('2026-03-10 20:00:00', 'UTC')]);
        $early = $this->inquiry(['created_at' => Carbon::parse('2026-03-10 05:00:00', 'UTC')]);

        $ids = fn (string $q) => array_column($this->getJson("/api/admin/inquiries?$q")->json('data'), 'id');

        $this->assertSame([$late->id], $ids('date_from=2026-03-11&date_to=2026-03-11'));
        $this->assertSame([$early->id], $ids('date_from=2026-03-10&date_to=2026-03-10'));
        $this->assertEqualsCanonicalizing([$late->id, $early->id], $ids('date_from=2026-03-10&date_to=2026-03-11'));
        $this->getJson('/api/admin/inquiries?date_from=2026-03-11&date_to=2026-03-10')->assertUnprocessable();
        $this->getJson('/api/admin/inquiries?date_from=11-03-2026')->assertUnprocessable();
    }

    public function test_status_transitions(): void
    {
        $inquiry = $this->inquiry();
        $set = fn (string $status) => $this->patchJson("/api/admin/inquiries/{$inquiry->id}/status", ['status' => $status]);

        $set('completed')->assertConflict()->assertJsonPath('code', 'invalid_status_transition');
        $set('in_progress')->assertConflict();
        $set('contacted')->assertOk()->assertJsonPath('data.status', 'contacted');
        $changed = $inquiry->fresh()->status_changed_at;

        $this->travel(5)->minutes();
        $set('contacted')->assertOk(); // repeating is harmless and keeps the timestamp
        $this->assertTrue($changed->equalTo($inquiry->fresh()->status_changed_at));

        $set('new')->assertConflict();
        $set('in_progress')->assertOk();
        $set('completed')->assertOk()->assertJsonPath('data.status', 'completed');
        $set('closed')->assertConflict();
        $set('new')->assertConflict();
        $this->patchJson("/api/admin/inquiries/{$inquiry->id}/status", ['status' => 'bogus'])->assertUnprocessable();
    }

    public function test_any_open_status_can_be_closed(): void
    {
        foreach (['new', 'contacted', 'in_progress'] as $status) {
            $inquiry = $this->inquiry(['status' => $status]);
            $this->patchJson("/api/admin/inquiries/{$inquiry->id}/status", ['status' => 'closed'])->assertOk();
        }
    }

    public function test_status_endpoint_cannot_change_other_fields(): void
    {
        $inquiry = $this->inquiry();
        $this->patchJson("/api/admin/inquiries/{$inquiry->id}/status", ['status' => 'contacted', 'full_name' => 'Hacked', 'source_path' => '/x'])
            ->assertJsonValidationErrors(['full_name', 'source_path']);
        $this->assertNotSame('Hacked', $inquiry->fresh()->full_name);
    }

    public function test_notes_are_created_by_the_session_admin_and_listed_oldest_first(): void
    {
        $inquiry = $this->inquiry();

        $this->postJson("/api/admin/inquiries/{$inquiry->id}/notes", ['body' => '  Called, will call back  '])->assertCreated()
            ->assertJsonPath('data.body', 'Called, will call back')->assertJsonPath('data.author.id', $this->admin->id)
            ->assertJsonPath('data.author.name', $this->admin->name);
        $this->travel(1)->minute();
        $this->postJson("/api/admin/inquiries/{$inquiry->id}/notes", ['body' => 'Second'])->assertCreated();

        $this->getJson("/api/admin/inquiries/{$inquiry->id}/notes")->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.body', 'Called, will call back')->assertJsonPath('data.1.body', 'Second');
    }

    public function test_note_validation_and_author_cannot_be_forged(): void
    {
        $inquiry = $this->inquiry();
        $url = "/api/admin/inquiries/{$inquiry->id}/notes";

        $this->postJson($url, [])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => '   '])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => str_repeat('a', 2001)])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => 'PAN ABCDE1234F'])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => 'Aadhaar 1234 5678 9012'])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => '<b>x</b>'])->assertJsonValidationErrors('body');
        $this->postJson($url, ['body' => 'ok', 'user_id' => 99, 'author_name' => 'Boss'])->assertJsonValidationErrors(['user_id', 'author_name']);
        $this->postJson('/api/admin/inquiries/9999/notes', ['body' => 'x'])->assertNotFound();
        $this->assertDatabaseCount('inquiry_notes', 0);
    }

    public function test_notes_survive_admin_account_removal_with_name_snapshot(): void
    {
        $inquiry = $this->inquiry();
        $this->postJson("/api/admin/inquiries/{$inquiry->id}/notes", ['body' => 'kept'])->assertCreated();
        $name = $this->admin->name;

        $this->admin->delete();
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        $this->getJson("/api/admin/inquiries/{$inquiry->id}/notes")->assertJsonPath('data.0.author.name', $name);
    }

    public function test_there_is_no_inquiry_delete_or_create_endpoint(): void
    {
        $inquiry = $this->inquiry();
        $this->deleteJson("/api/admin/inquiries/{$inquiry->id}")->assertStatus(405);
        $this->postJson('/api/admin/inquiries', [])->assertStatus(405);
        $this->putJson("/api/admin/inquiries/{$inquiry->id}", [])->assertStatus(405);
    }
}
