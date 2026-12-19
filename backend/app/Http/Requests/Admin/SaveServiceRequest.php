<?php

namespace App\Http\Requests\Admin;

use App\Models\Service;
use App\Rules\PlainText;
use App\Support\PublicPath;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveServiceRequest extends AdminFormRequest
{
    public function rules(): array
    {
        $req = $this->req();

        return [
            'category_id' => [$req, 'integer', Rule::exists('service_categories', 'id')],
            'name' => [$req, 'string', 'min:2', 'max:120', new PlainText],
            'slug' => [$req, 'string', 'max:120', 'regex:'.PublicPath::SLUG_PATTERN],
            'short_description' => [$req, 'string', 'min:1', 'max:500', new PlainText],
            'description' => [$req, 'string', 'min:1', 'max:20000', new PlainText],
            'icon_key' => ['sometimes', 'nullable', 'string', Rule::in(config('prachaar.icon_keys'))],
            'price_type' => [$req, 'string', Rule::in(Service::PRICE_TYPES)],
            'price_amount' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'price_unit' => ['sometimes', 'nullable', 'string', 'max:40', new PlainText],
            'price_note' => ['sometimes', 'nullable', 'string', 'max:500', new PlainText],
            'turnaround' => ['sometimes', 'nullable', 'string', 'max:120', new PlainText],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'seo_title' => ['sometimes', 'nullable', 'string', 'max:160', new PlainText],
            'seo_description' => ['sometimes', 'nullable', 'string', 'max:320', new PlainText],

            'steps' => ['sometimes', 'array', 'max:30'],
            'steps.*' => ['array:id,title,description,sort_order'],
            'steps.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'steps.*.title' => ['required', 'string', 'max:160', new PlainText],
            'steps.*.description' => ['nullable', 'string', 'max:2000', new PlainText],
            'steps.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000000'],

            'required_documents' => ['sometimes', 'array', 'max:50'],
            'required_documents.*' => ['array:id,name,note,group_name,sort_order'],
            'required_documents.*.id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'required_documents.*.name' => ['required', 'string', 'max:200', new PlainText],
            'required_documents.*.note' => ['nullable', 'string', 'max:500', new PlainText],
            'required_documents.*.group_name' => ['nullable', 'string', 'max:80', new PlainText],
            'required_documents.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000000'],

            'related_services' => ['sometimes', 'array', 'max:20'],
            'related_services.*' => ['array:service_id,sort_order'],
            'related_services.*.service_id' => ['required', 'integer', 'distinct', Rule::exists('services', 'id')],
            'related_services.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    protected function extraChecks(Validator $validator): void
    {
        /** @var Service|null $current */
        $current = $this->route('service');
        $type = $this->input('price_type', $current?->price_type);
        $amount = $this->has('price_amount') ? $this->input('price_amount') : $current?->price_amount;

        if (in_array($type, [Service::PRICE_FIXED, Service::PRICE_STARTING_FROM], true) && ($amount === null || $amount === '')) {
            $validator->errors()->add('price_amount', 'Enter an amount for this price type.');
        }

        if ($type === Service::PRICE_CONTACT_US && ($this->filled('price_amount') || $this->filled('price_unit'))) {
            $validator->errors()->add('price_type', 'Contact-us pricing cannot have an amount or unit.');
        }

        foreach ((array) $this->input('related_services', []) as $i => $row) {
            if ($current && is_array($row) && (int) ($row['service_id'] ?? 0) === $current->id) {
                $validator->errors()->add("related_services.$i.service_id", 'A service cannot be related to itself.');
            }
        }
    }
}
