<?php

namespace App\Http\Resources\Public;

use App\Models\Faq;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Faq */
class FaqResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $service = $this->service;

        return [
            'id' => $this->id,
            'question' => $this->question,
            'answer' => $this->answer,
            'category' => Support::categoryRef($this->groupingCategory()),
            'service' => $service ? ['id' => $service->id, 'name' => $service->name, 'path' => $service->path()] : null,
            'sort_order' => $this->sort_order,
        ];
    }
}
