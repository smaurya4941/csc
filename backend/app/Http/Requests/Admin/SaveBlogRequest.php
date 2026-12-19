<?php

namespace App\Http\Requests\Admin;

use App\Models\BlogPost;
use App\Rules\PlainText;
use App\Support\PublicPath;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveBlogRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $req = $this->req();

        return [
            'title' => [$req, 'string', 'min:2', 'max:200', new PlainText],
            'slug' => [$req, 'string', 'max:120', 'regex:'.PublicPath::SLUG_PATTERN],
            'excerpt' => [$req, 'string', 'min:1', 'max:600', new PlainText],
            'content' => [$req, 'string', 'min:1', 'max:100000', new PlainText],
            'author_name' => [$req, 'string', 'min:1', 'max:120', new PlainText],
            'featured_image_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media_assets', 'id')],
            'status' => ['sometimes', 'string', Rule::in([BlogPost::STATUS_DRAFT, BlogPost::STATUS_PUBLISHED])],
            'published_at' => ['sometimes', 'nullable', 'date'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:160', new PlainText],
            'seo_description' => ['sometimes', 'nullable', 'string', 'max:320', new PlainText],
            'related_services' => ['sometimes', 'array', 'max:20'],
            'related_services.*' => ['array:service_id,sort_order'],
            'related_services.*.service_id' => ['required', 'integer', 'distinct', Rule::exists('services', 'id')],
            'related_services.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    protected function extraChecks(Validator $validator): void
    {
        if ($this->filled('published_at') && ! $validator->errors()->has('published_at')) {
            if (strtotime((string) $this->input('published_at')) > time() + 60) {
                $validator->errors()->add('published_at', 'The publication date cannot be in the future.');
            }
        }
    }
}
