<?php

namespace Tests\Feature\Public;

use App\Models\Inquiry;
use App\Models\LegalPage;
use App\Models\Service;
use App\Services\Inquiries\InquiryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InquiryApiTest extends PublicApiTestCase
{
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        config(['prachaar.inquiries.per_minute' => 1000, 'prachaar.inquiries.per_hour' => 1000]);

        $this->service = $this->service(
            $this->category(['slug' => 'gst-services']),
            ['slug' => 'gst-registration', 'name' => 'GST Registration']
        );
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = [], string $type = 'service'): array
    {
        $base = [
            'submission_token' => (string) Str::uuid(),
            'type' => $type,
            'full_name' => 'Asha Verma',
            'mobile' => '9876543210',
            'service_id' => $this->service->id,
            'source_path' => '/services/gst-services/gst-registration',
            'consent' => true,
            'privacy_policy_version' => 1,
        ];

        if ($type === 'callback') {
            $base['source_path'] = '/';
        }
        if ($type === 'general') {
            unset($base['service_id']);
            $base['source_path'] = '/contact';
            $base['message'] = 'I need help.';
        }

        return $overrides + $base;
    }

    public function test_service_inquiry_is_stored_with_server_side_values(): void
    {
        $payload = $this->payload(['mobile' => '+91 9876543210', 'email' => 'asha@example.com', 'city' => 'Pune', 'message' => 'Hello']);

        $this->postJson('/api/inquiries', $payload)->assertCreated()->assertExactJson(['message' => 'Thank you. We will contact you shortly.']);

        $row = Inquiry::query()->sole();
        $this->assertSame('service', $row->type);
        $this->assertSame('+919876543210', $row->mobile);
        $this->assertSame('GST Registration', $row->service_name);
        $this->assertSame($this->service->id, $row->service_id);
        $this->assertSame('new', $row->status);
        $this->assertSame('/services/gst-services/gst-registration', $row->source_path);
        $this->assertSame(1, $row->privacy_policy_version);
        $this->assertNotNull($row->consent_at);
        $this->assertEquals($row->consent_at, $row->status_changed_at);
        $this->assertSame($payload['submission_token'], $row->submission_token);
    }

    public function test_callback_and_general_variants_persist(): void
    {
        $this->postJson('/api/inquiries', $this->payload([], 'callback'))->assertCreated();
        $this->postJson('/api/inquiries', $this->payload([], 'general'))->assertCreated();
        $this->postJson('/api/inquiries', $this->payload(['service_id' => $this->service->id], 'general'))->assertCreated();

        $this->assertSame(3, Inquiry::query()->count());
        $general = Inquiry::query()->where('type', 'general')->whereNull('service_id')->sole();
        $this->assertNull($general->service_name);
        $this->assertSame('/contact', $general->source_path);
    }

    public function test_the_response_never_leaks_submitted_data_or_identifiers(): void
    {
        $body = $this->postJson('/api/inquiries', $this->payload())->assertCreated()->getContent();

        $this->assertStringNotContainsString('Asha', $body);
        $this->assertStringNotContainsString('9876', $body);
        $this->assertArrayNotHasKey('submission_token', Inquiry::query()->first()->toArray());
    }

    public function test_mobile_numbers_are_normalised_and_validated(): void
    {
        foreach (['9876543210', '+919876543210', '+91 9876543210'] as $ok) {
            $this->postJson('/api/inquiries', $this->payload(['mobile' => $ok]))->assertCreated();
        }
        $this->assertSame(['+919876543210'], Inquiry::query()->pluck('mobile')->unique()->values()->all());

        foreach (['5876543210', '98765', '98765432101', '+1 9876543210', 'abcdefghij', '+91  9876543210'] as $bad) {
            $this->postJson('/api/inquiries', $this->payload(['mobile' => $bad]))->assertStatus(422)->assertJsonValidationErrors('mobile');
        }
    }

    public function test_field_validation_rules(): void
    {
        $cases = [
            'missing token' => [['submission_token' => null], 'submission_token'],
            'bad token' => [['submission_token' => 'not-a-uuid'], 'submission_token'],
            'bad type' => [['type' => 'other'], 'type'],
            'short name' => [['full_name' => 'A'], 'full_name'],
            'long name' => [['full_name' => str_repeat('a', 101)], 'full_name'],
            'bad email' => [['email' => 'nope'], 'email'],
            'long email' => [['email' => str_repeat('a', 250).'@x.io'], 'email'],
            'long city' => [['city' => str_repeat('a', 101)], 'city'],
            'long message' => [['message' => str_repeat('a', 1001)], 'message'],
            'service id missing' => [['service_id' => null], 'service_id'],
            'service id zero' => [['service_id' => 0], 'service_id'],
            'consent false' => [['consent' => false], 'consent'],
            'consent string' => [['consent' => 'true'], 'consent'],
            'consent missing' => [['consent' => null], 'consent'],
            'policy missing' => [['privacy_policy_version' => null], 'privacy_policy_version'],
            'array name' => [['full_name' => ['x']], 'full_name'],
            'array mobile' => [['mobile' => ['9876543210']], 'mobile'],
            'object message' => [['message' => ['a' => 'b']], 'message'],
            'absolute source' => [['source_path' => 'https://evil.example/'], 'source_path'],
            'protocol-relative source' => [['source_path' => '//evil.example'], 'source_path'],
        ];

        foreach ($cases as $label => [$override, $field]) {
            $this->postJson('/api/inquiries', $this->payload($override))
                ->assertStatus(422)->assertJsonValidationErrors($field, responseKey: 'errors');
            $this->assertSame(0, Inquiry::query()->count(), $label);
        }
    }

    public function test_general_inquiry_requires_a_message_and_service_inquiry_does_not(): void
    {
        $this->postJson('/api/inquiries', $this->payload(['message' => null], 'general'))->assertStatus(422)->assertJsonValidationErrors('message');
        $this->postJson('/api/inquiries', $this->payload(['message' => '   '], 'general'))->assertStatus(422);
        $this->postJson('/api/inquiries', $this->payload())->assertCreated();
    }

    public function test_extra_fields_and_uploads_are_rejected(): void
    {
        $this->postJson('/api/inquiries', $this->payload(['status' => 'closed']))->assertStatus(422)->assertJsonValidationErrors('status');
        $this->postJson('/api/inquiries', $this->payload(['service_name' => 'Hacked']))->assertStatus(422)->assertJsonValidationErrors('service_name');
        $this->postJson('/api/inquiries', $this->payload(['consent_at' => '2020-01-01']))->assertStatus(422);
        $this->post('/api/inquiries', $this->payload() + ['file' => UploadedFile::fake()->image('id.png')], ['Accept' => 'application/json'])->assertStatus(415);
        $this->assertSame(0, Inquiry::query()->count());
    }

    public function test_identity_numbers_and_markup_are_rejected_in_free_text(): void
    {
        $bad = ['ABCDE1234F', 'my pan abcde1234f ok', '1234 5678 9012', '123456789012', '1234-5678-9012', '<script>x</script>', 'a > b'];

        foreach (['full_name', 'city', 'message'] as $field) {
            foreach ($bad as $value) {
                $this->postJson('/api/inquiries', $this->payload([$field => $value]))
                    ->assertStatus(422)->assertJsonValidationErrors($field);
            }
        }
        $this->assertSame(0, Inquiry::query()->count());
        // Ordinary text, including digits and a phone-like number, is fine.
        $this->postJson('/api/inquiries', $this->payload(['message' => 'Call 98765 43210 after 5 pm, shop no. 12.']))->assertCreated();
    }

    public function test_replaying_the_same_submission_is_idempotent(): void
    {
        $payload = $this->payload(['email' => 'a@example.com']);

        $this->postJson('/api/inquiries', $payload)->assertCreated();
        $this->postJson('/api/inquiries', $payload)->assertOk()->assertExactJson(['message' => 'Thank you. We will contact you shortly.']);
        // Same normalized content in a different spelling is still the same submission.
        $this->postJson('/api/inquiries', ['mobile' => '+91 9876543210', 'submission_token' => strtoupper($payload['submission_token'])] + $payload)->assertOk();

        $this->assertSame(1, Inquiry::query()->count());
    }

    public function test_a_token_reused_for_different_content_conflicts(): void
    {
        $payload = $this->payload();
        $this->postJson('/api/inquiries', $payload)->assertCreated();

        $this->postJson('/api/inquiries', ['full_name' => 'Someone Else'] + $payload)
            ->assertStatus(409)->assertJsonPath('code', 'submission_conflict');
        $this->postJson('/api/inquiries', ['message' => 'changed'] + $payload)->assertStatus(409);

        $this->assertSame('Asha Verma', Inquiry::query()->sole()->full_name);
    }

    /** Makes a "concurrent request" commit the same token just before our insert. */
    private function raceWith(array $payload, array $competitor): void
    {
        $service = $this->service;

        $this->app->bind(InquiryService::class, fn () => new class($payload, $competitor, $service) extends InquiryService
        {
            public function __construct(private array $payload, private array $competitor, private Service $svc) {}

            protected function persist(array $data): Inquiry
            {
                DB::table('inquiries')->insert($this->competitor + [
                    'submission_token' => $this->payload['submission_token'], 'type' => 'service', 'full_name' => 'Asha Verma',
                    'mobile' => '+919876543210', 'service_id' => $this->svc->id, 'service_name' => 'GST Registration',
                    'source_path' => '/services/gst-services/gst-registration', 'consent_at' => now(), 'privacy_policy_version' => 1,
                    'status' => 'new', 'status_changed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);

                return parent::persist($data);
            }
        });
    }

    public function test_a_unique_token_race_resolves_to_the_winning_row(): void
    {
        $payload = $this->payload();
        $this->raceWith($payload, []);

        $this->postJson('/api/inquiries', $payload)->assertOk();
        $this->assertSame(1, Inquiry::query()->count());
    }

    public function test_a_race_with_different_content_is_a_conflict(): void
    {
        $payload = $this->payload();
        $this->raceWith($payload, ['full_name' => 'Different Person']);

        $this->postJson('/api/inquiries', $payload)->assertStatus(409)->assertJsonPath('code', 'submission_conflict');
        $this->assertSame('Different Person', Inquiry::query()->sole()->full_name);
    }

    public function test_service_must_be_public_and_source_must_match(): void
    {
        $inactive = $this->service($this->service->category, ['slug' => 'off', 'is_active' => false]);
        $hidden = $this->service($this->category(['slug' => 'hidden', 'is_active' => false]), ['slug' => 'x']);

        foreach ([$inactive->id, $hidden->id, 99999] as $id) {
            $this->postJson('/api/inquiries', $this->payload(['service_id' => $id]))->assertStatus(422)->assertJsonValidationErrors('service_id');
        }

        $this->postJson('/api/inquiries', $this->payload(['source_path' => '/services/gst-services/other']))->assertStatus(422)->assertJsonValidationErrors('source_path');
        $this->postJson('/api/inquiries', $this->payload(['source_path' => '/contact']))->assertStatus(422)->assertJsonValidationErrors('source_path');
        $this->postJson('/api/inquiries', $this->payload(['source_path' => '/contact'], 'callback'))->assertStatus(422);
        $this->postJson('/api/inquiries', $this->payload(['source_path' => '/'], 'general'))->assertStatus(422);
        // Case/trailing slash variants normalise to the canonical path.
        $this->postJson('/api/inquiries', $this->payload(['source_path' => '/Services/GST-services/gst-registration/?utm=1']))->assertCreated();
        $this->assertSame(1, Inquiry::query()->count());
    }

    public function test_the_service_name_snapshot_survives_renames(): void
    {
        $this->postJson('/api/inquiries', $this->payload())->assertCreated();
        $this->service->update(['name' => 'Renamed Service']);

        $this->assertSame('GST Registration', Inquiry::query()->sole()->service_name);
    }

    public function test_a_changed_privacy_policy_requires_fresh_consent(): void
    {
        LegalPage::query()->where('slug', 'privacy-policy')->update(['version' => 2]);

        $this->postJson('/api/inquiries', $this->payload())->assertStatus(409)->assertJsonPath('code', 'privacy_policy_changed');
        $this->assertSame(0, Inquiry::query()->count());

        $this->postJson('/api/inquiries', $this->payload(['privacy_policy_version' => 2]))->assertCreated();
        $this->assertSame(2, Inquiry::query()->sole()->privacy_policy_version);
    }

    public function test_replays_are_matched_before_the_policy_check(): void
    {
        $payload = $this->payload();
        $this->postJson('/api/inquiries', $payload)->assertCreated();
        LegalPage::query()->where('slug', 'privacy-policy')->update(['version' => 2]);

        $this->postJson('/api/inquiries', $payload)->assertOk();
    }

    public function test_populated_honeypot_gets_a_generic_422_and_stores_nothing(): void
    {
        $response = $this->postJson('/api/inquiries', $this->payload(['website' => 'http://spam.example']))->assertStatus(422);

        $this->assertSame(['message' => 'Please check your details and try again.'], $response->json());
        $this->postJson('/api/inquiries', $this->payload(['website' => ['x']]))->assertStatus(422)->assertExactJson(['message' => 'Please check your details and try again.']);
        $this->assertSame(0, Inquiry::query()->count());

        $this->postJson('/api/inquiries', $this->payload(['website' => '']))->assertCreated();
    }

    public function test_only_json_requests_are_accepted(): void
    {
        $this->post('/api/inquiries', $this->payload(), ['Accept' => 'application/json'])->assertStatus(415);
        $this->call('POST', '/api/inquiries', [], [], [], ['CONTENT_TYPE' => 'text/plain', 'HTTP_ACCEPT' => 'application/json'], 'x')->assertStatus(415);
        $this->assertSame(0, Inquiry::query()->count());
    }

    public function test_submissions_are_throttled_per_ip_with_retry_after(): void
    {
        config(['prachaar.inquiries.per_minute' => 2]);

        $this->postJson('/api/inquiries', $this->payload())->assertCreated();
        $this->postJson('/api/inquiries', $this->payload())->assertCreated();
        $this->postJson('/api/inquiries', $this->payload())->assertStatus(429)
            ->assertJsonPath('message', 'Too many inquiries. Please wait a moment and try again.')
            ->assertHeader('Retry-After');

        $this->assertSame(2, Inquiry::query()->count());
    }

    public function test_browser_requests_from_the_frontend_origin_need_no_csrf_token_or_cookies(): void
    {
        config(['sanctum.stateful' => ['localhost:3000']]);

        $response = $this->postJson('/api/inquiries', $this->payload(), ['Origin' => 'http://localhost:3000', 'Referer' => 'http://localhost:3000/contact']);

        $response->assertCreated();
        $this->assertEmpty($response->headers->getCookies(), 'public responses must not set session/CSRF cookies');
    }

    public function test_cors_allows_the_frontend_origin_for_the_post(): void
    {
        $this->call('OPTIONS', '/api/inquiries', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:3000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
    }

    public function test_there_is_no_public_way_to_read_inquiries(): void
    {
        Inquiry::factory()->create();

        $this->getJson('/api/inquiries')->assertStatus(405);
        $this->getJson('/api/inquiries/1')->assertNotFound();
        $this->deleteJson('/api/inquiries/1')->assertNotFound();
    }

    public function test_unavailable_services_do_not_block_other_inquiry_types(): void
    {
        $this->service->update(['is_active' => false]);

        $this->postJson('/api/inquiries', $this->payload([], 'general'))->assertCreated();
        $this->postJson('/api/inquiries', $this->payload([], 'callback'))->assertStatus(422);
    }
}
