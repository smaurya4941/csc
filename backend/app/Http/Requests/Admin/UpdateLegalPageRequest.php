<?php

namespace App\Http\Requests\Admin;

use App\Rules\PlainText;

class UpdateLegalPageRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'min:2', 'max:160', new PlainText],
            'content' => ['sometimes', 'string', 'min:1', 'max:100000', new PlainText],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:160', new PlainText],
            'seo_description' => ['sometimes', 'nullable', 'string', 'max:320', new PlainText],
        ];
    }
}
