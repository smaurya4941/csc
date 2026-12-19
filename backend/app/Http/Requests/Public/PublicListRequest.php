<?php

namespace App\Http\Requests\Public;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared collection query rules: page >= 1, per_page 1..50 (sitemap overrides),
 * plus tolerant boolean parsing for query-string flags ("true"/"false").
 */
class PublicListRequest extends FormRequest
{
    protected int $maxPerPage = 50;

    protected int $defaultPerPage = 20;

    /** Query keys that carry boolean flags. */
    protected array $booleanKeys = [];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach ($this->booleanKeys as $key) {
            if ($this->query->has($key)) {
                $value = $this->query($key);
                $normalized[$key] = match (is_string($value) ? strtolower($value) : $value) {
                    'true' => true,
                    'false' => false,
                    default => $value,
                };
            }
        }

        $this->merge($normalized);
    }

    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.$this->maxPerPage],
        ];
    }

    public function page(): int
    {
        return (int) $this->validated('page', 1);
    }

    public function perPage(): int
    {
        return (int) $this->validated('per_page', $this->defaultPerPage);
    }
}
