<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\Support;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Inquiry  Admin-only; never includes the submission token. */
class InquirySummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'full_name' => $this->full_name,
            'mobile' => $this->mobile,
            'service_id' => $this->service_id,
            'service_name' => $this->service_name,
            'status' => $this->status,
            'created_at' => Support::timestamp($this->created_at),
        ];
    }
}
