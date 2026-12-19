<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\LegalPageResource as PublicLegalPageResource;
use App\Http\Resources\Public\Support;
use Illuminate\Http\Request;

class LegalPageResource extends PublicLegalPageResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...parent::toArray($request),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'created_at' => Support::timestamp($this->created_at),
        ];
    }
}
