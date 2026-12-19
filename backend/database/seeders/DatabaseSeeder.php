<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Always creates the required singleton settings and fixed legal pages
     * (never overwriting edits). Dummy catalogue content is loaded only outside
     * production. No users or credentials are seeded.
     */
    public function run(): void
    {
        $this->call(BaselineSeeder::class);

        if (! app()->isProduction()) {
            $this->call(DummyContentSeeder::class);
        }
    }
}
