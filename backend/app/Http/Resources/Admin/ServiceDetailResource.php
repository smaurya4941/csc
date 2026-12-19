<?php

namespace App\Http\Resources\Admin;

use App\Models\Service;
use Illuminate\Http\Request;

/** @mixin Service  Expects category, steps, documents, faqs and relatedServices.category loaded. */
class ServiceDetailResource extends ServiceResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'description' => $this->description,
            'steps' => $this->steps->map(fn ($s) => [
                'id' => $s->id, 'title' => $s->title, 'description' => $s->description, 'sort_order' => $s->sort_order,
            ])->all(),
            'required_documents' => $this->documents->map(fn ($d) => [
                'id' => $d->id, 'name' => $d->name, 'note' => $d->note, 'group_name' => $d->group_name, 'sort_order' => $d->sort_order,
            ])->all(),
            'related_services' => $this->relatedServices->map(fn (Service $r) => [
                'service_id' => $r->id, 'name' => $r->name, 'sort_order' => (int) $r->pivot->sort_order, 'is_public' => $r->isPublic(),
            ])->all(),
            'faqs' => FaqResource::collection($this->faqs)->resolve($request),
        ];
    }
}
