<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LanguageSeeder::class,
            RegistrationMasterSeeder::class,
            AccessControlSeeder::class,
            LeadConfigurationSeeder::class,
            AiTrainingSeeder::class,
            BillingPlanSeeder::class,
        ]);
    }
}
