<?php

namespace App\Http\Requests\Admin;

use App\Models\MediaAsset;
use App\Rules\PlainText;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends AdminFormRequest
{
    public const PAGES = ['home', 'services', 'about', 'contact', 'blog', 'faqs'];

    /** Allowed keys of every object inside a JSON list column. */
    private const LIST_KEYS = [
        'social_links' => ['label', 'url'],
        'home_steps' => ['title', 'description'],
        'statistics' => ['value', 'label'],
        'testimonials' => ['quote', 'display_name', 'role', 'rating'],
        'about_values' => ['title', 'description'],
        'team' => ['display_name', 'role', 'description'],
    ];

    public function rules(): array
    {
        $text = fn (int $max, bool $nullable = false) => ['sometimes', $nullable ? 'nullable' : 'required', 'string', "max:$max", new PlainText];
        $phone = ['string', 'regex:/^\+[1-9]\d{7,14}$/'];
        $https = ['string', 'max:2048', 'url:https'];
        $image = fn () => ['sometimes', 'nullable', 'integer', Rule::exists('media_assets', 'id')];

        return [
            'site_name' => $text(120),
            'tagline' => $text(255),
            'logo_id' => $image(),
            'favicon_id' => $image(),
            'default_share_image_id' => $image(),
            'is_demo' => ['sometimes', 'boolean'],

            'phones' => ['sometimes', 'array', 'max:3'],
            'phones.*' => ['required', ...$phone, 'distinct'],
            'whatsapp_number' => ['sometimes', 'nullable', ...$phone],
            'email' => ['sometimes', 'nullable', 'string', 'email', 'max:254'],
            'address' => $text(1000, true),
            'working_hours' => $text(255, true),
            'map_url' => ['sometimes', 'nullable', ...$https],

            'social_links' => ['sometimes', 'array', 'max:8'],
            'social_links.*.label' => ['required', 'string', 'max:120', new PlainText],
            'social_links.*.url' => ['required', ...$https],

            'hero_headline' => $text(200),
            'hero_description' => $text(600),
            'hero_trust_items' => ['sometimes', 'array', 'max:3'],
            'hero_trust_items.*' => ['required', 'string', 'max:120', new PlainText],
            'home_steps' => ['sometimes', 'array', 'max:4'],
            'home_steps.*.title' => ['required', 'string', 'max:120', new PlainText],
            'home_steps.*.description' => ['required', 'string', 'max:600', new PlainText],
            'statistics' => ['sometimes', 'array', 'max:4'],
            'statistics.*.value' => ['required', 'string', 'max:40', new PlainText],
            'statistics.*.label' => ['required', 'string', 'max:120', new PlainText],
            'testimonials' => ['sometimes', 'array', 'max:6'],
            'testimonials.*.quote' => ['required', 'string', 'max:600', new PlainText],
            'testimonials.*.display_name' => ['required', 'string', 'max:120', new PlainText],
            'testimonials.*.role' => ['required', 'string', 'max:120', new PlainText],
            'testimonials.*.rating' => ['required', 'integer', 'between:1,5'],

            'about_story' => $text(20000),
            'about_mission' => $text(20000),
            'about_values' => ['sometimes', 'array', 'max:8'],
            'about_values.*.title' => ['required', 'string', 'max:120', new PlainText],
            'about_values.*.description' => ['required', 'string', 'max:600', new PlainText],
            'team' => ['sometimes', 'array', 'max:12'],
            'team.*.display_name' => ['required', 'string', 'max:120', new PlainText],
            'team.*.role' => ['required', 'string', 'max:120', new PlainText],
            'team.*.description' => ['required', 'string', 'max:600', new PlainText],
            'credentials' => ['sometimes', 'array', 'max:12'],
            'credentials.*' => ['required', 'string', 'max:255', new PlainText],

            'footer_text' => $text(500),
            'disclaimer_text' => $text(500),
            'default_title_template' => ['sometimes', 'required', 'string', 'max:200', 'regex:/\{title\}/', new PlainText],
            'default_meta_description' => $text(320),
            'page_seo' => ['sometimes', 'array'],
            'page_seo.*' => ['array:title,description'],
            'page_seo.*.title' => ['nullable', 'string', 'max:160', new PlainText],
            'page_seo.*.description' => ['nullable', 'string', 'max:320', new PlainText],
            'allow_indexing' => ['sometimes', 'boolean'],
            'sitemap_enabled' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phones.*.regex' => 'Use international format, e.g. +919876543210.',
            'whatsapp_number.regex' => 'Use international format, e.g. +919876543210.',
            'default_title_template.regex' => 'The template must contain {title}.',
            '*.url' => 'Enter a valid https:// address.',
            'map_url.url' => 'Enter a valid https:// address.',
        ];
    }

    protected function extraChecks(Validator $validator): void
    {
        foreach (self::LIST_KEYS as $field => $keys) {
            foreach ((array) $this->input($field, []) as $i => $row) {
                foreach (is_array($row) ? array_diff(array_keys($row), $keys) : [] as $extra) {
                    $validator->errors()->add("$field.$i.$extra", 'This field is not accepted.');
                }
            }
        }

        foreach (array_diff(array_keys((array) $this->input('page_seo', [])), self::PAGES) as $page) {
            $validator->errors()->add("page_seo.$page", 'Unknown page.');
        }

        // Favicons must be PNG.
        if ($this->filled('favicon_id') && ! $validator->errors()->has('favicon_id')) {
            $mime = MediaAsset::query()->whereKey($this->input('favicon_id'))->value('mime_type');
            if ($mime !== 'image/png') {
                $validator->errors()->add('favicon_id', 'The favicon must be a PNG image.');
            }
        }
    }
}
