<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\Support;
use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Faq  Expects category and service.category loaded. */
class FaqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'answer' => $this->answer,
            'category_id' => $this->category_id,
            'service_id' => $this->service_id,
            'category' => Support::categoryRef($this->groupingCategory()),
            'service_name' => $this->service?->name,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'created_at' => Support::timestamp($this->created_at),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
