<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\Support;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service  Expects `category` loaded. */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => Support::categoryRef($this->category),
            'name' => $this->name,
            'slug' => $this->slug,
            'path' => $this->path(),
            'short_description' => $this->short_description,
            'icon_key' => $this->icon_key,
            'price_type' => $this->price_type,
            'price_amount' => $this->price_amount,
            'price_unit' => $this->price_unit,
            'price_note' => $this->price_note,
            'turnaround' => $this->turnaround,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'is_public' => $this->isPublic(),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'created_at' => Support::timestamp($this->created_at),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
