<?php

namespace App\Http\Resources\Public;

use App\Models\MediaAsset;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MediaAsset */
class ImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url(),
            'alt_text' => $this->alt_text,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    /** Nullable convenience for optional relations. */
    public static function maybe(?MediaAsset $asset): ?array
    {
        return $asset ? (new self($asset))->resolve() : null;
    }
}
