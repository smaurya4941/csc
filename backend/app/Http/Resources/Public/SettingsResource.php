<?php

namespace App\Http\Resources\Public;

use App\Models\LegalPage;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SiteSetting */
class SettingsResource extends JsonResource
{
    /** Fixed pages that always appear in page_seo, even if unset. */
    private const PAGES = ['home', 'services', 'about', 'contact', 'blog', 'faqs'];

    public function toArray(Request $request): array
    {
        return [
            'site_name' => $this->site_name,
            'tagline' => $this->tagline,
            'logo' => ImageResource::maybe($this->logo),
            'favicon' => ImageResource::maybe($this->favicon),
            'is_demo' => $this->is_demo,
            'phones' => $this->phones,
            'whatsapp_number' => $this->whatsapp_number,
            'email' => $this->email,
            'address' => $this->address,
            'working_hours' => $this->working_hours,
            'map_url' => $this->map_url,
            'social_links' => $this->social_links,
            'hero_headline' => $this->hero_headline,
            'hero_description' => $this->hero_description,
            'hero_trust_items' => $this->hero_trust_items,
            'home_steps' => $this->home_steps,
            'statistics' => $this->statistics,
            'testimonials' => $this->testimonials,
            'about_story' => $this->about_story,
            'about_mission' => $this->about_mission,
            'about_values' => $this->about_values,
            'team' => $this->team,
            'credentials' => $this->credentials,
            'footer_text' => $this->footer_text,
            'disclaimer_text' => $this->disclaimer_text,
            'default_title_template' => $this->default_title_template,
            'default_meta_description' => $this->default_meta_description,
            'default_share_image' => ImageResource::maybe($this->defaultShareImage),
            'page_seo' => $this->pageSeo(),
            // Effective value: demo mode and non-production always disable indexing.
            'allow_indexing' => $this->effectiveAllowIndexing(),
            'sitemap_enabled' => $this->sitemap_enabled,
            'privacy_policy_version' => LegalPage::privacyPolicyVersion(),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }

    /** @return array<string, array{title: ?string, description: ?string}> */
    private function pageSeo(): array
    {
        $stored = $this->page_seo ?? [];
        $seo = [];

        foreach (self::PAGES as $page) {
            $seo[$page] = Support::seo($stored[$page]['title'] ?? null, $stored[$page]['description'] ?? null);
        }

        return $seo;
    }
}
