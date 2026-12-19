<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Adds portable CHECK constraints (enforced by MySQL 8.0.16+ and MariaDB 10.2+).
 *
 * Laravel's schema builder has no CHECK helper and SQLite (used by the fast test
 * run) cannot ALTER TABLE ADD CONSTRAINT, so constraints are only created on
 * MySQL-family drivers. Application-level validation remains the first line of defence.
 */
final class SchemaChecks
{
    public static function add(string $table, string $name, string $expression): void
    {
        if (! self::supported()) {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` CHECK ({$expression})");
    }

    public static function supported(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }
}
