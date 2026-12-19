<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\Support;
use Illuminate\Http\Request;

/** Never includes the submission token. */
class InquiryDetailResource extends InquirySummaryResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'email' => $this->email,
            'city' => $this->city,
            'message' => $this->message,
            'source_path' => $this->source_path,
            'consent_at' => Support::timestamp($this->consent_at),
            'privacy_policy_version' => $this->privacy_policy_version,
            'status_changed_at' => Support::timestamp($this->status_changed_at),
            'updated_at' => Support::timestamp($this->updated_at),
        ];
    }
}
