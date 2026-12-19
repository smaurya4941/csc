<?php

namespace App\Services\Admin;

use App\Models\Service;
use App\Services\Catalogue\CatalogueSlugManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates/updates a service together with its owned collections in a single
 * transaction. Omitted collections are preserved; supplied ones replace the
 * stored set (existing ids kept, new rows inserted, omitted rows removed).
 * Any failure rolls everything back, including slug aliases.
 */
class ServiceWriter
{
    private const SCALARS = [
        'category_id', 'name', 'slug', 'short_description', 'description', 'icon_key', 'price_type',
        'price_amount', 'price_unit', 'price_note', 'turnaround', 'sort_order', 'is_active', 'is_featured',
        'seo_title', 'seo_description',
    ];

    public function __construct(private readonly CatalogueSlugManager $slugs) {}

    /** @param array<string, mixed> $data validated payload */
    public function save(?Service $service, array $data): Service
    {
        // Child rows touch their parent; the parent is touched once at the end instead.
        $saved = null;
        Model::withoutTouching(function () use (&$saved, $service, $data) {
            $saved = DB::transaction(function () use ($service, $data) {
                $service ??= new Service;
                $attributes = array_intersect_key($data, array_flip(self::SCALARS));

                // Contact-us pricing never carries an amount or unit.
                $type = $attributes['price_type'] ?? $service->price_type;
                if ($type === Service::PRICE_CONTACT_US) {
                    $attributes['price_amount'] = null;
                    $attributes['price_unit'] = null;
                }

                $service = $this->slugs->saveService($service, $attributes);

                if (array_key_exists('steps', $data)) {
                    $this->replaceChildren($service, $service->steps(), 'steps', $data['steps'], fn ($r) => [
                        'title' => $r['title'], 'description' => $r['description'] ?? null,
                    ]);
                }

                if (array_key_exists('required_documents', $data)) {
                    $this->replaceChildren($service, $service->documents(), 'required_documents', $data['required_documents'], fn ($r) => [
                        'name' => $r['name'], 'note' => $r['note'] ?? null, 'group_name' => $r['group_name'] ?? null,
                    ]);
                }

                if (array_key_exists('related_services', $data)) {
                    $service->relatedServices()->sync(
                        collect($data['related_services'])->mapWithKeys(fn ($r, $i) => [
                            (int) $r['service_id'] => ['sort_order' => $r['sort_order'] ?? $i],
                        ])->all()
                    );
                }

                $service->touch();

                return $service;
            });
        });

        return $saved;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  callable(array): array  $map
     */
    private function replaceChildren(Service $service, HasMany $relation, string $field, array $rows, callable $map): void
    {
        // Children touch their parent; hand them the parent so that never lazy-loads.
        $existing = $relation->get()->each->setRelation('service', $service)->keyBy('id');

        foreach ($rows as $i => $row) {
            if (! empty($row['id']) && ! $existing->has((int) $row['id'])) {
                throw ValidationException::withMessages(["$field.$i.id" => ['This item does not belong to the service.']]);
            }
        }

        $keep = collect($rows)->pluck('id')->filter()->map(fn ($id) => (int) $id)->all();
        $existing->reject(fn ($child, $id) => in_array($id, $keep, true))->each->delete();

        foreach ($rows as $i => $row) {
            $values = $map($row) + ['sort_order' => $row['sort_order'] ?? $i];

            if (! empty($row['id'])) {
                $existing[(int) $row['id']]->update($values);
            } else {
                $child = $relation->make($values);
                $child->setRelation('service', $service);
                $child->save();
            }
        }
    }
}
