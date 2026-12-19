<?php

namespace App\Http\Requests\Public;

use App\Support\PublicPath;
use Illuminate\Foundation\Http\FormRequest;

class ResolveRedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:360', function (string $attribute, mixed $value, \Closure $fail) {
                if (is_string($value) && PublicPath::normalize($value) === null) {
                    $fail('The path must be a relative website path.');
                }
            }],
        ];
    }

    public function normalizedPath(): string
    {
        return PublicPath::normalize($this->validated('path'));
    }
}
