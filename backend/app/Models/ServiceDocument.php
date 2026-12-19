<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A checklist label only; never a customer document or identity number. */
class ServiceDocument extends Model
{
    protected $touches = ['service'];

    protected $fillable = ['service_id', 'name', 'note', 'group_name', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
