<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RecapPeriodType;
use App\Services\EnergyCalculationService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EnergyRecapSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $service = app(EnergyCalculationService::class);
        $referenceDate = now();

        $service->recalculateAndStore(RecapPeriodType::Daily, $referenceDate);
        $service->recalculateAndStore(RecapPeriodType::Monthly, $referenceDate);
    }
}
