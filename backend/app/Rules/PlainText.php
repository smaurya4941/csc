<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Plain text only: rejects anything that looks like an HTML tag or comment. */
class PlainText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/<\s*[a-z\/!?]/i', $value)) {
            $fail('Use plain text only; HTML markup is not allowed.');
        }
    }
}
