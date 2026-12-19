<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Singleton row (id = 1) holding branding, contact, home/about content and SEO. */
class SiteSetting extends Model
{
    public const SINGLETON_ID = 1;

    public $incrementing = false;

    protected $keyType = 'int';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'allow_indexing' => 'boolean',
            'sitemap_enabled' => 'boolean',
            'phones' => 'array',
            'social_links' => 'array',
            'hero_trust_items' => 'array',
            'home_steps' => 'array',
            'statistics' => 'array',
            'testimonials' => 'array',
            'about_values' => 'array',
            'team' => 'array',
            'credentials' => 'array',
            'page_seo' => 'array',
        ];
    }

    public static function current(): ?self
    {
        return static::query()->with(['logo', 'favicon', 'defaultShareImage'])->find(self::SINGLETON_ID);
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'logo_id');
    }

    public function favicon(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'favicon_id');
    }

    public function defaultShareImage(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'default_share_image_id');
    }

    /**
     * Crawler indexing is only ever on for a verified, non-demo production site,
     * regardless of the editable flag.
     */
    public function effectiveAllowIndexing(): bool
    {
        return $this->allow_indexing && ! $this->is_demo && app()->isProduction();
    }
}
