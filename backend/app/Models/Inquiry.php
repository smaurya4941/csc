<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inquiry extends Model
{
    use HasFactory;

    public const TYPE_SERVICE = 'service';

    public const TYPE_CALLBACK = 'callback';

    public const TYPE_GENERAL = 'general';

    public const TYPES = [self::TYPE_SERVICE, self::TYPE_CALLBACK, self::TYPE_GENERAL];

    public const STATUS_NEW = 'new';

    public const STATUSES = ['new', 'contacted', 'in_progress', 'completed', 'closed'];

    /** Created only through InquiryService; nothing is mass-assignable from requests. */
    protected $guarded = [];

    /** The retry token is never serialised (admin API must not expose it). */
    protected $hidden = ['submission_token'];

    protected function casts(): array
    {
        return [
            'consent_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'privacy_policy_version' => 'integer',
        ];
    }

    /** Allowed forward-only status changes (repeating the current status is a no-op). */
    public const TRANSITIONS = [
        'new' => ['contacted', 'closed'],
        'contacted' => ['in_progress', 'closed'],
        'in_progress' => ['completed', 'closed'],
        'completed' => [],
        'closed' => [],
    ];

    public function notes(): HasMany
    {
        return $this->hasMany(InquiryNote::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
