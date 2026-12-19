<?php

namespace App\Http\Resources\Public;

use App\Models\LegalPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LegalPage */
class LegalPageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'content' => $this->content,
            'path' => $this->path(),
            'version' => $this->version,
            'seo' => Support::seo($this->seo_title, $this->seo_description),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
