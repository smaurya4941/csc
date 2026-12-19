<?php

namespace App\Http\Resources\Public;

use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceCategory */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...Support::categoryRef($this->resource),
            'description' => $this->description,
            'icon_key' => $this->icon_key,
            'image' => ImageResource::maybe($this->image),
            'is_featured' => $this->is_featured,
            'sort_order' => $this->sort_order,
            'seo' => Support::seo($this->seo_title, $this->seo_description),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
