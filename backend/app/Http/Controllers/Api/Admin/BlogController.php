<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\SaveBlogRequest;
use App\Http\Resources\Admin\BlogResource;
use App\Models\BlogPost;
use App\Services\Catalogue\CatalogueSlugManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BlogController extends AdminController
{
    private const FIELDS = ['title', 'slug', 'excerpt', 'content', 'author_name', 'featured_image_id', 'status', 'published_at', 'seo_title', 'seo_description'];

    public function __construct(private readonly CatalogueSlugManager $slugs) {}

    public function index(ListRequest $request): JsonResponse
    {
        $status = $request->validated('status');

        if ($status !== null && ! in_array($status, [BlogPost::STATUS_DRAFT, BlogPost::STATUS_PUBLISHED], true)) {
            throw ValidationException::withMessages(['status' => ['Choose draft or published.']]);
        }

        $page = BlogPost::query()
            ->with('featuredImage')
            ->when($request->term(), fn ($q, $term) => $q->whereRaw("lower(blog_posts.title) like ? escape '!'", [mb_strtolower($this->like($term))]))
            ->when($status, fn ($q, $s) => $q->where('blog_posts.status', $s))
            ->orderByDesc('blog_posts.created_at')->orderByDesc('blog_posts.id')
            ->paginate($request->perPage(), ['blog_posts.*'], page: $request->page());

        return $this->collection($page, BlogResource::class);
    }

    public function store(SaveBlogRequest $request): JsonResponse
    {
        return $this->item($this->detail($this->persist(new BlogPost, $request->validated())), 201);
    }

    public function show(BlogPost $blog): JsonResponse
    {
        return $this->item($this->detail($blog));
    }

    public function update(SaveBlogRequest $request, BlogPost $blog): JsonResponse
    {
        return $this->item($this->detail($this->persist($blog, $request->validated())));
    }

    public function destroy(BlogPost $blog): Response
    {
        $blog->delete();

        return response()->noContent();
    }

    /** @param array<string, mixed> $data */
    private function persist(BlogPost $post, array $data): BlogPost
    {
        return DB::transaction(function () use ($post, $data) {
            $attributes = array_intersect_key($data, array_flip(self::FIELDS));
            $status = $attributes['status'] ?? $post->status ?? BlogPost::STATUS_DRAFT;
            $date = array_key_exists('published_at', $attributes) ? $attributes['published_at'] : $post->published_at;

            if (array_key_exists('published_at', $attributes) && $attributes['published_at'] !== null) {
                $attributes['published_at'] = Carbon::parse($attributes['published_at'])->utc();
                $date = $attributes['published_at'];
            }

            // Publishing needs a date: default to now (the DB also enforces this).
            if ($status === BlogPost::STATUS_PUBLISHED && $date === null) {
                $attributes['published_at'] = now();
            }

            $attributes['status'] = $status;
            $post = $this->slugs->saveBlog($post, $attributes);

            if (array_key_exists('related_services', $data)) {
                $post->services()->sync(
                    collect($data['related_services'])->mapWithKeys(fn ($r, $i) => [
                        (int) $r['service_id'] => ['sort_order' => $r['sort_order'] ?? $i],
                    ])->all()
                );
            }

            return $post;
        });
    }

    private function detail(BlogPost $post): BlogResource
    {
        $post = BlogPost::query()->with(['featuredImage', 'services' => fn ($q) => $q->with('category')
            ->orderBy('blog_post_service.sort_order')->orderBy('services.id')])->findOrFail($post->id);

        return (new BlogResource($post))->withDetail();
    }
}
