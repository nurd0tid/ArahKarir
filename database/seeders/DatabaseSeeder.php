<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            ReferenceProfileDataSeeder::class,
        ]);

        if (filter_var(config('demo.seed_enabled'), FILTER_VALIDATE_BOOL)) {
            $this->call(DemoScenarioSeeder::class);
        }
    }
}
