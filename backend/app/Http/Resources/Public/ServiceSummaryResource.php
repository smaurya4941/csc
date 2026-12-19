<?php

namespace App\Http\Resources\Public;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'path' => $this->path(),
            'category' => Support::categoryRef($this->category),
            'short_description' => $this->short_description,
            'icon_key' => $this->icon_key,
            'price' => [
                'type' => $this->price_type,
                'amount' => $this->price_amount,
                'currency' => 'INR',
                'unit' => $this->price_unit,
                'note' => $this->price_note,
            ],
            'turnaround' => $this->turnaround,
            'is_featured' => $this->is_featured,
            'sort_order' => $this->sort_order,
            'seo' => Support::seo($this->seo_title, $this->seo_description),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
