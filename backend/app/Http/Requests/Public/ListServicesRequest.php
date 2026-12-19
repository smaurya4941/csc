<?php

namespace App\Http\Requests\Public;

use App\Support\PublicPath;

class ListServicesRequest extends PublicListRequest
{
    protected array $booleanKeys = ['featured'];

    public function rules(): array
    {
        return parent::rules() + [
            'category' => ['sometimes', 'string', 'max:120', 'regex:'.PublicPath::SLUG_PATTERN],
            'featured' => ['sometimes', 'boolean'],
            'q' => ['sometimes', 'string', 'min:1', 'max:100'],
        ];
    }
}
