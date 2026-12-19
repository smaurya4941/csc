<?php

namespace Database\Seeders;

use App\Models\LegalPage;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Production-safe initialisation: creates ONLY the singleton settings row and the
 * three fixed legal pages, with minimal placeholders and indexing disabled.
 * Idempotent and non-destructive: existing (edited) rows are never overwritten.
 * Replace the placeholders with approved real content before launch.
 */
class BaselineSeeder extends Seeder
{
    public function run(): void
    {
        if (! SiteSetting::query()->whereKey(SiteSetting::SINGLETON_ID)->exists()) {
            $settings = new SiteSetting([
                'site_name' => 'Prachaar',
                'tagline' => 'Documentation and business registration assistance',
                'is_demo' => true,
                'phones' => [],
                'social_links' => [],
                'hero_headline' => 'Placeholder headline',
                'hero_description' => 'Placeholder description. Replace with approved content.',
                'hero_trust_items' => [],
                'home_steps' => [],
                'statistics' => [],
                'testimonials' => [],
                'about_story' => 'Placeholder. Replace with approved content.',
                'about_mission' => 'Placeholder. Replace with approved content.',
                'about_values' => [],
                'team' => [],
                'credentials' => [],
                'footer_text' => 'Placeholder footer text.',
                'disclaimer_text' => 'Placeholder disclaimer text.',
                'default_title_template' => '{title} | Prachaar',
                'default_meta_description' => 'Placeholder description.',
                'page_seo' => [],
                'allow_indexing' => false,
                'sitemap_enabled' => true,
            ]);
            $settings->id = SiteSetting::SINGLETON_ID;
            $settings->save();
        }

        $pages = [
            'privacy-policy' => 'Privacy Policy',
            'terms-and-conditions' => 'Terms and Conditions',
            'disclaimer' => 'Disclaimer',
        ];

        foreach ($pages as $slug => $title) {
            if (! LegalPage::query()->where('slug', $slug)->exists()) {
                $page = new LegalPage(['title' => $title, 'content' => 'Placeholder. Replace with approved content before launch.', 'version' => 1]);
                $page->slug = $slug;
                $page->save();
            }
        }
    }
}
