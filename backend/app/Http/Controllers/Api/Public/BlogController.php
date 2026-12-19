<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Requests\Public\ListBlogsRequest;
use App\Http\Resources\Public\BlogDetailResource;
use App\Http\Resources\Public\BlogSummaryResource;
use App\Models\BlogPost;
use Illuminate\Http\JsonResponse;

class BlogController extends PublicController
{
    public function index(ListBlogsRequest $request): JsonResponse
    {
        $page = BlogPost::query()
            ->published()
            ->with('featuredImage')
            ->newestFirst()
            ->paginate($request->perPage(), ['blog_posts.*'], page: $request->page());

        return $this->collection($page, BlogSummaryResource::class);
    }

    public function show(string $slug): BlogDetailResource
    {
        $post = BlogPost::query()->published()->with('featuredImage')->where('blog_posts.slug', $slug)->firstOrFail();

        $post->setRelation('services', $post->services()
            ->public()
            ->with('category')
            ->orderBy('blog_post_service.sort_order')
            ->orderBy('services.id')
            ->get());

        $related = BlogPost::query()->published()->with('featuredImage')
            ->where('blog_posts.id', '<>', $post->id)
            ->newestFirst()
            ->limit(3)
            ->get();

        return (new BlogDetailResource($post))->withRelatedPosts($related);
    }
}
