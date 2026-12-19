<?php

namespace App\Http\Resources\Public;

use App\Models\Service;
use Illuminate\Http\Request;

/**
 * Expects steps, documents, public faqs and public relatedServices to be
 * loaded by the controller so visibility rules live in one place.
 *
 * @mixin Service
 */
class ServiceDetailResource extends ServiceSummaryResource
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
            'faqs' => FaqResource::collection($this->faqs)->resolve($request),
            'related_services' => ServiceSummaryResource::collection($this->relatedServices)->resolve($request),
        ];
    }
}
