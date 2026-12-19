<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\SettingsResource as PublicSettingsResource;
use App\Http\Resources\Public\Support;
use Illuminate\Http\Request;

/** Public settings fields plus raw ids and the configured (not effective) crawler flag. */
class SettingsResource extends PublicSettingsResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'logo_id' => $this->logo_id,
            'favicon_id' => $this->favicon_id,
            'default_share_image_id' => $this->default_share_image_id,
            'allow_indexing' => $this->allow_indexing,
            'effective_allow_indexing' => $this->effectiveAllowIndexing(),
            'created_at' => Support::timestamp($this->created_at),
        ];
    }
}
