<?php

namespace App\Http\Requests\Admin;

use App\Rules\NoIdentityNumbers;

class StoreInquiryNoteRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'min:1', 'max:2000', new NoIdentityNumbers]];
    }
}
