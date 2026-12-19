<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    use HasFactory;

    protected $touches = ['service'];

    protected $fillable = ['category_id', 'service_id', 'question', 'answer', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** Active, and any associated category/service must itself be public. */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('faqs.is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('faqs.category_id')
                ->orWhereHas('category', fn (Builder $c) => $c->where('is_active', true)))
            ->where(fn (Builder $q) => $q->whereNull('faqs.service_id')
                ->orWhereHas('service', fn (Builder $s) => $s->public()));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('faqs.sort_order')->orderBy('faqs.id');
    }

    /** Category used for grouping: the direct one, else the owning service's category. */
    public function groupingCategory(): ?ServiceCategory
    {
        return $this->category ?? $this->service?->category;
    }
}
