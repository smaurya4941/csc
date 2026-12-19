<?php

namespace App\Http\Requests\Admin;

use App\Rules\PlainText;

class StoreMediaRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $max = config('prachaar.media.max_dimension');

        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.config('prachaar.media.max_kilobytes'),
                "dimensions:min_width=1,min_height=1,max_width=$max,max_height=$max"],
            'alt_text' => ['required', 'string', 'min:1', 'max:200', new PlainText],
        ];
    }
}
