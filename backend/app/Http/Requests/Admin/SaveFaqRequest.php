<?php

namespace App\Http\Requests\Admin;

use App\Models\Faq;
use App\Rules\PlainText;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveFaqRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $req = $this->req();

        return [
            'question' => [$req, 'string', 'min:3', 'max:255', new PlainText],
            'answer' => [$req, 'string', 'min:1', 'max:20000', new PlainText],
            'category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('service_categories', 'id')],
            'service_id' => ['sometimes', 'nullable', 'integer', Rule::exists('services', 'id')],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function extraChecks(Validator $validator): void
    {
        /** @var Faq|null $current */
        $current = $this->route('faq');
        $category = $this->has('category_id') ? $this->input('category_id') : $current?->category_id;
        $service = $this->has('service_id') ? $this->input('service_id') : $current?->service_id;

        if ($category !== null && $service !== null) {
            $validator->errors()->add('service_id', 'Link an FAQ to a category or a service, not both.');
        }
    }
}
