<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\ImageResource;
use App\Http\Resources\Public\Support;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceCategory  Expects `image` loaded. */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'path' => $this->path(),
            'description' => $this->description,
            'icon_key' => $this->icon_key,
            'image' => ImageResource::maybe($this->image),
            'image_id' => $this->image_id,
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'services_count' => $this->services_count ?? null,
            'created_at' => Support::timestamp($this->created_at),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
