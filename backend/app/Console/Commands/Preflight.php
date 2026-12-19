<?php

namespace App\Console\Commands;

use App\Support\ProductionPreflight;
use Illuminate\Console\Command;

class Preflight extends Command
{
    protected $signature = 'app:preflight {--strict : Treat warnings as failures}';

    protected $description = 'Audit the current environment for production readiness (read-only, prints no secrets)';

    public function handle(ProductionPreflight $preflight): int
    {
        $results = $preflight->run();

        foreach ($results as $r) {
            $label = match ($r['level']) {
                'pass' => '<info>PASS</info>',
                'warn' => '<comment>WARN</comment>',
                default => '<error>FAIL</error>',
            };
            $this->line(sprintf('%s  %-26s %s', $label, $r['check'], $r['message']));
        }

        $fails = ProductionPreflight::failures($results);
        $warns = count(array_filter($results, fn ($r) => $r['level'] === 'warn'));
        $this->newLine();
        $this->line("{$fails} failure(s), {$warns} warning(s).");

        return $fails > 0 || ($this->option('strict') && $warns > 0) ? self::FAILURE : self::SUCCESS;
    }
}
