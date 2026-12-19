<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Internal staff note on an inquiry. Created only by the admin API. */
class InquiryNote extends Model
{
    protected $fillable = ['inquiry_id', 'user_id', 'author_name', 'body'];

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
