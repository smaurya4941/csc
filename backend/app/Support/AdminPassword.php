<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** Single definition of the admin password policy (CLI and API). */
final class AdminPassword
{
    public const MIN_LENGTH = 12;

    public static function rule(): Password
    {
        return Password::min(self::MIN_LENGTH)->letters()->mixedCase()->numbers();
    }
}
