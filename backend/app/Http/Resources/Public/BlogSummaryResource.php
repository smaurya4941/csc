<?php

namespace App\Http\Resources\Public;

use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BlogPost */
class BlogSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'path' => $this->path(),
            'excerpt' => $this->excerpt,
            'author_name' => $this->author_name,
            'featured_image' => ImageResource::maybe($this->featuredImage),
            'published_at' => Support::timestamp($this->published_at),
            'seo' => Support::seo($this->seo_title, $this->seo_description),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
