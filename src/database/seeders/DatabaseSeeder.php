<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            DeliverableTemplateSeeder::class,
            ProjectStatusSeeder::class,
            RiskCategorySeeder::class,
            DemoProjectSeeder::class,
            InitiationDemoSeeder::class,
            PlanningDemoSeeder::class,
            ExecutionDemoSeeder::class,
            MonitoringDemoSeeder::class,
            ClosingDemoSeeder::class,
            DemoCmiCompletoSeeder::class,
        ]);
    }
}
