<?php

namespace App\Models;

use App\Support\PublicPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BlogPost extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'title', 'slug', 'excerpt', 'content', 'author_name', 'featured_image_id',
        'status', 'published_at', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'featured_image_id');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'blog_post_service')->withPivot('sort_order');
    }

    /** Published with a publication date at or before now. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('blog_posts.status', self::STATUS_PUBLISHED)
            ->whereNotNull('blog_posts.published_at')
            ->where('blog_posts.published_at', '<=', now());
    }

    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('blog_posts.published_at')->orderByDesc('blog_posts.id');
    }

    public function path(): string
    {
        return PublicPath::blog($this->slug);
    }
}
