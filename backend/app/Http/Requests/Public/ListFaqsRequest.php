<?php

namespace App\Http\Requests\Public;

use App\Support\PublicPath;

class ListFaqsRequest extends PublicListRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'category' => ['sometimes', 'string', 'max:120', 'regex:'.PublicPath::SLUG_PATTERN, 'prohibits:group,service_id'],
            'service_id' => ['sometimes', 'integer', 'min:1', 'prohibits:group,category'],
            'group' => ['sometimes', 'string', 'in:general'],
        ];
    }
}
