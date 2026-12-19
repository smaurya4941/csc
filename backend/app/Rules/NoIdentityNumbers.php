<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Plain text only: rejects HTML markup and patterns that look like PAN or
 * Aadhaar numbers so identity data is never collected through free-text fields.
 */
class NoIdentityNumbers implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (
            preg_match('/\b[A-Z]{5}\d{4}[A-Z]\b/i', $value)
            || preg_match('/\b\d{4}[ -]?\d{4}[ -]?\d{4}\b/', $value)
            || preg_match('/[<>]/', $value)
        ) {
            $fail('Use plain text and leave out identity numbers.');
        }
    }
}
