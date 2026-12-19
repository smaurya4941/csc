<?php

namespace App\Http\Resources\Public;

use App\Models\BlogPost;
use Illuminate\Http\Request;

/** @mixin BlogPost */
class BlogDetailResource extends BlogSummaryResource
{
    /** @var iterable<BlogPost> */
    public iterable $relatedPosts = [];

    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'content' => $this->content,
            'related_services' => ServiceSummaryResource::collection($this->services)->resolve($request),
            'related_posts' => BlogSummaryResource::collection($this->relatedPosts)->resolve($request),
        ];
    }

    public function withRelatedPosts(iterable $posts): static
    {
        $this->relatedPosts = $posts;

        return $this;
    }
}
