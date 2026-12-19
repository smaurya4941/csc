<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Base for admin writes. Authorisation is enforced by route middleware
 * (auth:sanctum + admin). Unknown top-level keys are rejected, never ignored,
 * so clients cannot smuggle fields such as ids, timestamps or is_admin.
 */
abstract class AdminFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function isUpdate(): bool
    {
        return in_array($this->method(), ['PATCH', 'PUT'], true);
    }

    /** "required" on create, "sometimes" on partial update. */
    protected function req(): string
    {
        return $this->isUpdate() ? 'sometimes' : 'required';
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $allowed = collect(array_keys($this->rules()))->map(fn ($k) => explode('.', $k)[0])->unique()->all();

            foreach (array_diff(array_keys($this->all()), $allowed) as $key) {
                $validator->errors()->add((string) $key, 'This field is not accepted.');
            }

            $this->extraChecks($validator);
        });
    }

    /** Cross-field checks that need the whole validated payload. */
    protected function extraChecks(Validator $validator): void {}
}
