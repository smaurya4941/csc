<?php

namespace App\Http\Requests\Admin;

use App\Rules\PlainText;

class UpdateMediaRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return ['alt_text' => ['required', 'string', 'min:1', 'max:200', new PlainText]];
    }
}
