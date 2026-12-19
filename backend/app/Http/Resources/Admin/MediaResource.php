<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\ImageResource;
use App\Http\Resources\Public\Support;
use Illuminate\Http\Request;

class MediaResource extends ImageResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'created_at' => Support::timestamp($this->created_at),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
