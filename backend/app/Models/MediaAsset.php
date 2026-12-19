<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    protected $fillable = ['path', 'mime_type', 'size_bytes', 'width', 'height', 'alt_text'];

    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    /** Public URL generated server-side from configured public storage. */
    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
