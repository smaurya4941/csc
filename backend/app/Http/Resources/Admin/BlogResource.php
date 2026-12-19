<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\ImageResource;
use App\Http\Resources\Public\Support;
use App\Models\BlogPost;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogPost  Expects featuredImage loaded (and services.category for detail). */
class BlogResource extends JsonResource
{
    public bool $detail = false;

    public function withDetail(): static
    {
        $this->detail = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'path' => $this->path(),
            'excerpt' => $this->excerpt,
            'author_name' => $this->author_name,
            'featured_image' => ImageResource::maybe($this->featuredImage),
            'featured_image_id' => $this->featured_image_id,
            'status' => $this->status,
            'is_public' => $this->status === BlogPost::STATUS_PUBLISHED && $this->published_at !== null && $this->published_at->lte(now()),
            'published_at' => Support::timestamp($this->published_at),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'created_at' => Support::timestamp($this->created_at),
            'updated_at' => Support::timestamp($this->updated_at),
        ];

        if ($this->detail) {
            $data['content'] = $this->content;
            $data['related_services'] = $this->services->map(fn (Service $s) => [
                'service_id' => $s->id, 'name' => $s->name, 'sort_order' => (int) $s->pivot->sort_order, 'is_public' => $s->isPublic(),
            ])->all();
        }

        return $data;
    }
}
