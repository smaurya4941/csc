<?php

namespace App\Http\Requests\Admin;

use App\Rules\PlainText;
use App\Support\PublicPath;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $req = $this->req();

        return [
            'name' => [$req, 'string', 'min:2', 'max:120', new PlainText],
            'slug' => [$req, 'string', 'max:120', 'regex:'.PublicPath::SLUG_PATTERN],
            'description' => [$req, 'string', 'min:1', 'max:20000', new PlainText],
            'icon_key' => ['sometimes', 'nullable', 'string', Rule::in(config('prachaar.icon_keys'))],
            'image_id' => ['sometimes', 'nullable', 'integer', Rule::exists('media_assets', 'id')],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:160', new PlainText],
            'seo_description' => ['sometimes', 'nullable', 'string', 'max:320', new PlainText],
        ];
    }

    public function messages(): array
    {
        return ['slug.regex' => 'Use lowercase letters, numbers and single hyphens only.'];
    }
}
