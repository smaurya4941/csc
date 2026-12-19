<?php

namespace App\Models;

use App\Support\PublicPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    public const PRICE_FIXED = 'fixed';

    public const PRICE_STARTING_FROM = 'starting_from';

    public const PRICE_CONTACT_US = 'contact_us';

    public const PRICE_TYPES = [self::PRICE_FIXED, self::PRICE_STARTING_FROM, self::PRICE_CONTACT_US];

    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description', 'icon_key',
        'price_type', 'price_amount', 'price_unit', 'price_note', 'turnaround',
        'sort_order', 'is_active', 'is_featured', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'price_amount' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ServiceStep::class)->orderBy('sort_order')->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ServiceDocument::class)->orderBy('sort_order')->orderBy('id');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
    }

    public function relatedServices(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'related_services', 'service_id', 'related_service_id')
            ->withPivot('sort_order');
    }

    public function blogPosts(): BelongsToMany
    {
        return $this->belongsToMany(BlogPost::class, 'blog_post_service')->withPivot('sort_order');
    }

    /** Public only when the service and its category are both active. */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_active'), true)
            ->whereHas('category', fn (Builder $category) => $category->where('is_active', true));
    }

    /** Category order/id first, then service order/id (deterministic). */
    public function scopeOrdered(Builder $query): Builder
    {
        $categoryOrder = ServiceCategory::query()
            ->select('sort_order')
            ->whereColumn('service_categories.id', 'services.category_id');

        return $query->orderBy($categoryOrder)
            ->orderBy('services.category_id')
            ->orderBy('services.sort_order')
            ->orderBy('services.id');
    }

    public function path(): string
    {
        return PublicPath::service($this->category->slug, $this->slug);
    }

    public function isPublic(): bool
    {
        return $this->is_active && (bool) $this->category?->is_active;
    }
}
