<?php

namespace Tests\Feature\Quality;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Inquiry;
use Tests\Feature\Admin\ManagementTestCase;

/**
 * Phase 11: every admin write/list endpoint must answer wrong-typed input with a
 * 4xx validation response, never a 500 (which would also hide a real bug).
 */
class AdminInputFuzzTest extends ManagementTestCase
{
    /** Field names accepted anywhere in the admin API, gathered from the Form Requests. */
    private function fieldNames(): array
    {
        $names = [];
        foreach (glob(app_path('Http/Requests/Admin/*.php')) as $file) {
            preg_match_all("/^\s*'([a-z_]+(?:\.\*(?:\.[a-z_]+)?)?)' =>/m", (string) file_get_contents($file), $m);
            foreach ($m[1] as $name) {
                $names[] = explode('.', $name)[0];
            }
        }

        return array_values(array_unique($names));
    }

    private function badValues(): array
    {
        return [
            'array' => ['x', 'y'],
            'object' => ['a' => ['b' => 'c']],
            'int' => 12345,
            'bool' => true,
            'null' => null,
            'long' => str_repeat('é', 5000),
            'html' => '<script>alert(1)</script>',
            'nul' => "a\0b",
        ];
    }

    public function test_field_discovery_found_the_admin_fields(): void
    {
        $names = $this->fieldNames();
        foreach (['name', 'slug', 'status', 'price_type', 'steps', 'phones', 'content'] as $expected) {
            $this->assertContains($expected, $names);
        }
        $this->assertGreaterThan(40, count($names));
    }

    public function test_wrong_typed_input_never_produces_a_server_error(): void
    {
        $category = $this->category();
        $service = $this->service($category);
        $faq = Faq::factory()->create();
        $blog = BlogPost::factory()->create();
        $inquiry = Inquiry::factory()->create();

        $endpoints = [
            ['POST', '/api/admin/categories'],
            ['PATCH', "/api/admin/categories/{$category->id}"],
            ['POST', '/api/admin/services'],
            ['PATCH', "/api/admin/services/{$service->id}"],
            ['POST', '/api/admin/faqs'],
            ['PATCH', "/api/admin/faqs/{$faq->id}"],
            ['POST', '/api/admin/blogs'],
            ['PATCH', "/api/admin/blogs/{$blog->id}"],
            ['PATCH', '/api/admin/legal-pages/privacy-policy'],
            ['PATCH', '/api/admin/settings'],
            ['PATCH', "/api/admin/inquiries/{$inquiry->id}/status"],
            ['POST', "/api/admin/inquiries/{$inquiry->id}/notes"],
            ['PATCH', '/api/admin/password'],
        ];

        $failures = [];
        foreach ($endpoints as [$method, $uri]) {
            foreach ($this->badValues() as $label => $bad) {
                $body = array_fill_keys($this->fieldNames(), $bad);
                $status = $this->json($method, $uri, $body)->getStatusCode();
                if ($status >= 500) {
                    $failures[] = "$method $uri all-fields=$label → $status";
                }
            }

            // One field at a time catches validators that crash only on a specific key.
            foreach ($this->fieldNames() as $field) {
                foreach (['array' => ['x'], 'object' => ['a' => 'b'], 'null' => null] as $label => $bad) {
                    $status = $this->json($method, $uri, [$field => $bad])->getStatusCode();
                    if ($status >= 500) {
                        $failures[] = "$method $uri $field=$label → $status";
                    }
                }
            }
        }

        $this->assertSame([], $failures, implode("\n", array_slice($failures, 0, 25)));
    }

    public function test_hostile_list_filters_never_produce_a_server_error(): void
    {
        $failures = [];
        $lists = ['categories', 'services', 'faqs', 'blogs', 'media', 'inquiries', 'legal-pages'];
        $params = ['q', 'status', 'service_id', 'category_id', 'date_from', 'date_to', 'page', 'per_page', 'sort', 'type', 'published', 'active'];

        foreach ($lists as $list) {
            foreach ($params as $param) {
                foreach (['array' => ['x'], 'object' => ['a' => 'b'], 'nul' => "a\0b", 'like' => '%_\\', 'sql' => "' OR 1=1 --", 'neg' => '-1', 'huge' => '99999999999999999999'] as $label => $bad) {
                    $status = $this->getJson("/api/admin/$list?".http_build_query([$param => $bad]))->getStatusCode();
                    if ($status >= 500) {
                        $failures[] = "$list $param=$label → $status";
                    }
                }
            }
        }

        $this->assertSame([], $failures, implode("\n", array_slice($failures, 0, 25)));
    }

    public function test_non_numeric_and_missing_ids_are_404_not_500(): void
    {
        foreach (['categories', 'services', 'faqs', 'blogs', 'media', 'inquiries'] as $resource) {
            foreach (['abc', '0', '-1', '99999999999999999999', '1;drop', '%00'] as $id) {
                $this->getJson("/api/admin/$resource/$id")->assertNotFound();
            }
            $this->getJson("/api/admin/$resource/987654")->assertNotFound();
        }
        $this->getJson('/api/admin/legal-pages/nope')->assertNotFound();
    }
}
