<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\RecapPeriodType;
use App\Models\Lamp;
use App\Services\EnergyCalculationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateEnergyRecapCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'energy:recap
        {--period=daily : Periode rekapitulasi (daily atau monthly)}
        {--date= : Tanggal acuan (YYYY-MM-DD), default hari ini}
        {--lamp= : ID lampu tertentu (opsional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menghitung dan menyimpan rekapitulasi konsumsi energi periodik (adaptif vs baseline 100%) ke database.';

    /**
     * Execute the console command.
     */
    public function handle(EnergyCalculationService $energyCalculationService): int
    {
        $periodOption = strtoupper(trim((string) $this->option('period')));
        $periodType = RecapPeriodType::tryFrom($periodOption);

        if ($periodType === null) {
            $this->error("Periode \"{$periodOption}\" tidak valid. Gunakan daily atau monthly.");

            return self::FAILURE;
        }

        $dateInput = $this->option('date');
        $referenceDate = filled($dateInput) ? Carbon::parse((string) $dateInput) : now();

        $lampOption = $this->option('lamp');
        $lamp = null;

        if (filled($lampOption)) {
            $lamp = Lamp::query()->find((int) $lampOption);

            if ($lamp === null) {
                $this->error("Lampu dengan ID {$lampOption} tidak ditemukan.");

                return self::FAILURE;
            }
        }

        $recaps = $energyCalculationService->recalculateAndStore($periodType, $referenceDate, $lamp);

        $this->info(sprintf(
            'Rekapitulasi energi %s (%s) berhasil disimpan (%d baris).',
            strtolower($periodType->label()),
            $referenceDate->format('Y-m-d'),
            $recaps->count(),
        ));

        return self::SUCCESS;
    }
}
