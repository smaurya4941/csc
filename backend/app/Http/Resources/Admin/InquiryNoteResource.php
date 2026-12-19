<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\Public\Support;
use App\Models\InquiryNote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InquiryNote  Expects `author` loaded. */
class InquiryNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'author' => ['id' => $this->user_id, 'name' => $this->author?->name ?? $this->author_name],
            'created_at' => Support::timestamp($this->created_at),
        ];
    }
}
