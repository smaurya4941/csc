<?php

namespace App\Http\Requests\Admin;

use App\Models\Inquiry;
use Illuminate\Validation\Rule;

class UpdateInquiryStatusRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return ['status' => ['required', 'string', Rule::in(Inquiry::STATUSES)]];
    }
}
