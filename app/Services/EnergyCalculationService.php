<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\RecapPeriodType;
use App\Models\EnergyRecap;
use App\Models\Lamp;
use App\Models\SensorReading;
use App\Models\SensorReadingHistory;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class EnergyCalculationService
{
    public const DEFAULT_NOMINAL_POWER_WATT = 100.0;

    public const DEFAULT_TARIFF_PER_KWH = 1500.0;

    public const DEFAULT_READING_INTERVAL_MINUTES = 60;

    public function defaultNominalPowerWatt(): float
    {
        return (float) config('services.energy_recap.default_nominal_power_watt', self::DEFAULT_NOMINAL_POWER_WATT);
    }

    public function tariffPerKwh(): float
    {
        return (float) config('services.energy_recap.tariff_per_kwh', self::DEFAULT_TARIFF_PER_KWH);
    }

    public function defaultReadingIntervalMinutes(): int
    {
        return max(1, (int) config('services.energy_recap.default_reading_interval_minutes', self::DEFAULT_READING_INTERVAL_MINUTES));
    }

    /**
     * Resolve start and end timestamps for a daily or monthly recap period.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public function resolvePeriodBounds(RecapPeriodType $periodType, CarbonInterface $referenceDate): array
    {
        return match ($periodType) {
            RecapPeriodType::Daily => [
                $referenceDate->copy()->startOfDay(),
                $referenceDate->copy()->endOfDay(),
            ],
            RecapPeriodType::Monthly => [
                $referenceDate->copy()->startOfMonth(),
                $referenceDate->copy()->endOfMonth(),
            ],
        };
    }

    /**
     * Calculate adaptive vs 100% always-bright energy consumption (Wh/kWh) for one lamp in a period (KAN-56 / KF-13).
     *
     * @return array{
     *     operating_seconds: int,
     *     operating_minutes: int,
     *     operating_hours: float,
     *     reading_count: int,
     *     nominal_power_watt: float,
     *     actual_energy_wh: float,
     *     actual_energy_kwh: float,
     *     baseline_energy_wh: float,
     *     baseline_energy_kwh: float,
     *     saved_energy_wh: float,
     *     saved_energy_kwh: float,
     *     saving_percentage: float,
     *     tariff_per_kwh: float,
     *     estimated_cost_actual_idr: float,
     *     estimated_cost_baseline_idr: float,
     *     estimated_cost_savings_idr: float
     * }
     */
    public function calculateLampPeriodEnergy(
        Lamp $lamp,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        ?float $tariffPerKwh = null,
        ?float $nominalPowerOverride = null,
    ): array {
        $nominalPowerWatt = $nominalPowerOverride !== null
            ? max(0.0, $nominalPowerOverride)
            : ($lamp->nominal_power_watt > 0
                ? (float) $lamp->nominal_power_watt
                : $this->defaultNominalPowerWatt());
        $tariff = $tariffPerKwh ?? $this->tariffPerKwh();
        $readings = $this->loadChronologicalReadings($lamp, $periodStart, $periodEnd);

        $readingCount = $readings->count();
        $operatingSeconds = 0;
        $actualEnergyWh = 0.0;
        $baselineEnergyWh = 0.0;

        if ($readingCount > 0) {
            $tailMinutes = $this->defaultReadingIntervalMinutes();

            for ($index = 0; $index < $readingCount; $index++) {
                $current = $readings->get($index);
                $currentTime = $current->recorded_at;

                if ($currentTime === null) {
                    continue;
                }

                $intervalStart = $currentTime->lt($periodStart) ? $periodStart->copy() : $currentTime->copy();

                if ($index + 1 < $readingCount) {
                    $nextTime = $readings->get($index + 1)?->recorded_at;
                    $intervalEnd = $nextTime !== null && $nextTime->lt($periodEnd)
                        ? $nextTime->copy()
                        : $periodEnd->copy();
                } else {
                    $tailEnd = $intervalStart->copy()->addMinutes($tailMinutes);
                    $intervalEnd = $tailEnd->lt($periodEnd) ? $tailEnd : $periodEnd->copy();
                }

                if ($intervalEnd->lte($intervalStart)) {
                    continue;
                }

                if ((string) $current->power_status !== 'ON') {
                    continue;
                }

                $seconds = (int) $intervalStart->diffInSeconds($intervalEnd);
                $hours = $seconds / 3600;
                $actualWatt = max(0.0, (float) $current->power_watt);

                $operatingSeconds += $seconds;
                $actualEnergyWh += $actualWatt * $hours;
                $baselineEnergyWh += $nominalPowerWatt * $hours;
            }
        }

        return $this->buildMetricsPayload(
            $operatingSeconds,
            $readingCount,
            $nominalPowerWatt,
            $actualEnergyWh,
            $baselineEnergyWh,
            $tariff,
        );
    }

    /**
     * Calculate and persist daily or monthly energy recaps (per lamp + overall aggregate) in the database (KAN-56).
     *
     * @return Collection<int, EnergyRecap>
     */
    public function recalculateAndStore(
        RecapPeriodType $periodType,
        CarbonInterface $referenceDate,
        ?Lamp $lamp = null,
        ?float $tariffPerKwh = null,
    ): Collection {
        [$periodStart, $periodEnd] = $this->resolvePeriodBounds($periodType, $referenceDate);
        $tariff = $tariffPerKwh ?? $this->tariffPerKwh();
        $calculatedAt = now();

        /** @var Collection<int, EnergyRecap> $storedRecaps */
        $storedRecaps = DB::transaction(function () use ($periodType, $periodStart, $periodEnd, $lamp, $tariff, $calculatedAt): Collection {
            if ($lamp !== null) {
                $metrics = $this->calculateLampPeriodEnergy($lamp, $periodStart, $periodEnd, $tariff);
                $recap = $this->persistRecap(
                    $periodType,
                    $periodStart,
                    $periodEnd,
                    $lamp->id,
                    'LAMP-'.$lamp->id,
                    $metrics,
                    $calculatedAt,
                    "Rekapitulasi {$periodType->label()} lampu {$lamp->lamp_code} terhadap mode 100% selalu terang.",
                );

                return new Collection([$recap]);
            }

            $lamps = Lamp::query()->orderBy('id')->get();
            $results = new Collection;

            $totalOperatingSeconds = 0;
            $totalReadingCount = 0;
            $totalNominalPowerWatt = 0.0;
            $totalActualWh = 0.0;
            $totalBaselineWh = 0.0;

            foreach ($lamps as $lampItem) {
                $metrics = $this->calculateLampPeriodEnergy($lampItem, $periodStart, $periodEnd, $tariff);

                $results->push($this->persistRecap(
                    $periodType,
                    $periodStart,
                    $periodEnd,
                    $lampItem->id,
                    'LAMP-'.$lampItem->id,
                    $metrics,
                    $calculatedAt,
                    "Rekapitulasi {$periodType->label()} lampu {$lampItem->lamp_code} terhadap mode 100% selalu terang.",
                ));

                $totalOperatingSeconds += $metrics['operating_seconds'];
                $totalReadingCount += $metrics['reading_count'];
                $totalNominalPowerWatt += $metrics['nominal_power_watt'];
                $totalActualWh += $metrics['actual_energy_wh'];
                $totalBaselineWh += $metrics['baseline_energy_wh'];
            }

            $aggregateMetrics = $this->buildMetricsPayload(
                $totalOperatingSeconds,
                $totalReadingCount,
                $totalNominalPowerWatt,
                $totalActualWh,
                $totalBaselineWh,
                $tariff,
            );

            $results->push($this->persistRecap(
                $periodType,
                $periodStart,
                $periodEnd,
                null,
                'ALL',
                $aggregateMetrics,
                $calculatedAt,
                sprintf(
                    'Rekapitulasi %s agregat seluruh lampu (%d unit) dibandingkan baseline 100%% selalu terang.',
                    $periodType->label(),
                    $lamps->count(),
                ),
            ));

            return $results;
        });

        return $storedRecaps->load('lamp');
    }

    /**
     * Generate an energy consumption comparison report (Baseline 100% vs Adaptive) with time-series chart data (KAN-57 / KF-13).
     *
     * @return array{
     *     filters: array{
     *         period: string,
     *         start_date: string,
     *         end_date: string,
     *         lamp_id: int|null
     *     },
     *     summary: array{
     *         total_baseline_kwh: float,
     *         total_adaptive_kwh: float,
     *         energy_saved_kwh: float,
     *         efficiency_percentage: float
     *     },
     *     chart_data: array<int, array{
     *         label: string,
     *         period_start: string,
     *         period_end: string,
     *         baseline_kwh: float,
     *         adaptive_kwh: float,
     *         saved_kwh: float,
     *         efficiency_percentage: float
     *     }>
     * }
     */
    public function generateEnergyRecapReport(
        string $period = 'daily',
        ?CarbonInterface $startDate = null,
        ?CarbonInterface $endDate = null,
        ?Lamp $lamp = null,
    ): array {
        $normalizedPeriod = in_array($period, ['daily', 'weekly', 'monthly'], true) ? $period : 'daily';
        [$rangeStart, $rangeEnd] = $this->resolveReportDateRange($normalizedPeriod, $startDate, $endDate);
        $rangeEndExclusive = $rangeEnd->copy()->startOfDay()->addDay();

        $buckets = $this->buildChartBuckets($normalizedPeriod, $rangeStart, $rangeEnd);

        $lamps = $lamp !== null
            ? new Collection([$lamp])
            : Lamp::query()->orderBy('id')->get();

        if ($lamps->isNotEmpty()) {
            $readingsByLamp = $this->loadBulkChronologicalReadings($lamps, $rangeStart, $rangeEnd);
            $tailMinutes = $this->defaultReadingIntervalMinutes();

            foreach ($lamps as $lampItem) {
                $nominalPowerWatt = $lampItem->nominal_power_watt > 0
                    ? (float) $lampItem->nominal_power_watt
                    : $this->defaultNominalPowerWatt();

                /** @var Collection<int, SensorReadingHistory|SensorReading> $readings */
                $readings = $readingsByLamp->get($lampItem->id, new Collection);
                $readingCount = $readings->count();

                for ($index = 0; $index < $readingCount; $index++) {
                    $current = $readings->get($index);
                    $currentTime = $current?->recorded_at;

                    if ($current === null || $currentTime === null) {
                        continue;
                    }

                    $intervalStart = $currentTime->lt($rangeStart) ? $rangeStart->copy() : $currentTime->copy();

                    if ($index + 1 < $readingCount) {
                        $nextTime = $readings->get($index + 1)?->recorded_at;
                        $intervalEnd = $nextTime !== null && $nextTime->lt($rangeEndExclusive)
                            ? $nextTime->copy()
                            : $rangeEndExclusive->copy();
                    } else {
                        $tailEnd = $intervalStart->copy()->addMinutes($tailMinutes);
                        $intervalEnd = $tailEnd->lt($rangeEndExclusive) ? $tailEnd : $rangeEndExclusive->copy();
                    }

                    if ($intervalEnd->lte($intervalStart) || (string) $current->power_status !== 'ON') {
                        continue;
                    }

                    $actualWatt = (float) $current->power_watt > 0
                        ? (float) $current->power_watt
                        : ((int) $current->intensity_percent > 0
                            ? $nominalPowerWatt * ((int) $current->intensity_percent / 100)
                            : 0.0);

                    foreach ($buckets as $bucketIndex => $bucket) {
                        if ($bucket['end_exclusive']->lte($intervalStart) || $bucket['start']->gte($intervalEnd)) {
                            continue;
                        }

                        $overlapStart = $intervalStart->gt($bucket['start']) ? $intervalStart : $bucket['start'];
                        $overlapEnd = $intervalEnd->lt($bucket['end_exclusive']) ? $intervalEnd : $bucket['end_exclusive'];
                        $seconds = (int) $overlapStart->diffInSeconds($overlapEnd);

                        if ($seconds <= 0) {
                            continue;
                        }

                        $hours = $seconds / 3600;
                        $buckets[$bucketIndex]['adaptive_wh'] += $actualWatt * $hours;
                        $buckets[$bucketIndex]['baseline_wh'] += $nominalPowerWatt * $hours;
                    }
                }
            }
        }

        $totalBaselineWh = 0.0;
        $totalAdaptiveWh = 0.0;
        $chartData = [];

        foreach ($buckets as $bucket) {
            $baselineWh = $bucket['baseline_wh'];
            $adaptiveWh = $bucket['adaptive_wh'];
            $totalBaselineWh += $baselineWh;
            $totalAdaptiveWh += $adaptiveWh;

            $baselineKwh = $baselineWh / 1000;
            $adaptiveKwh = $adaptiveWh / 1000;
            $savedKwh = $baselineKwh - $adaptiveKwh;
            $efficiency = $baselineWh > 0 ? (($baselineWh - $adaptiveWh) / $baselineWh) * 100 : 0.0;

            $chartData[] = [
                'label' => $bucket['label'],
                'period_start' => $bucket['period_start'],
                'period_end' => $bucket['period_end'],
                'baseline_kwh' => round($baselineKwh, 6),
                'adaptive_kwh' => round($adaptiveKwh, 6),
                'saved_kwh' => round($savedKwh, 6),
                'efficiency_percentage' => round($efficiency, 2),
            ];
        }

        $totalBaselineKwh = $totalBaselineWh / 1000;
        $totalAdaptiveKwh = $totalAdaptiveWh / 1000;
        $energySavedKwh = $totalBaselineKwh - $totalAdaptiveKwh;
        $efficiencyPercentage = $totalBaselineWh > 0
            ? (($totalBaselineWh - $totalAdaptiveWh) / $totalBaselineWh) * 100
            : 0.0;

        return [
            'filters' => [
                'period' => $normalizedPeriod,
                'start_date' => $rangeStart->toDateString(),
                'end_date' => $rangeEnd->toDateString(),
                'lamp_id' => $lamp?->id,
            ],
            'summary' => [
                'total_baseline_kwh' => round($totalBaselineKwh, 6),
                'total_adaptive_kwh' => round($totalAdaptiveKwh, 6),
                'energy_saved_kwh' => round($energySavedKwh, 6),
                'efficiency_percentage' => round($efficiencyPercentage, 2),
            ],
            'chart_data' => $chartData,
        ];
    }

    /**
     * Resolve inclusive start and end timestamps for the energy recap report query.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function resolveReportDateRange(
        string $period,
        ?CarbonInterface $startDate,
        ?CarbonInterface $endDate,
    ): array {
        if ($startDate !== null && $endDate !== null) {
            return [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ];
        }

        if ($startDate !== null) {
            $start = $startDate->copy()->startOfDay();
            $todayEnd = Carbon::now()->endOfDay();

            return [
                $start,
                $todayEnd->gte($start) ? $todayEnd : $start->copy()->endOfDay(),
            ];
        }

        $end = $endDate !== null ? $endDate->copy()->endOfDay() : match ($period) {
            'weekly' => Carbon::now()->endOfWeek(),
            'monthly' => Carbon::now()->endOfMonth(),
            default => Carbon::now()->endOfDay(),
        };

        $start = match ($period) {
            'weekly' => $end->copy()->subWeeks(3)->startOfWeek(),
            'monthly' => $end->copy()->subMonths(5)->startOfMonth(),
            default => $end->copy()->subDays(6)->startOfDay(),
        };

        return [$start, $end];
    }

    /**
     * Build ordered time buckets for daily, weekly, or monthly chart aggregation.
     *
     * @return array<int, array{
     *     label: string,
     *     period_start: string,
     *     period_end: string,
     *     start: CarbonInterface,
     *     end_exclusive: CarbonInterface,
     *     baseline_wh: float,
     *     adaptive_wh: float
     * }>
     */
    private function buildChartBuckets(
        string $period,
        CarbonInterface $rangeStart,
        CarbonInterface $rangeEnd,
    ): array {
        $buckets = [];
        $rangeEndExclusive = $rangeEnd->copy()->startOfDay()->addDay();

        if ($period === 'weekly') {
            $cursor = $rangeStart->copy()->startOfWeek();

            while ($cursor->lte($rangeEnd)) {
                $weekStart = $cursor->copy()->startOfWeek();
                $weekEndInclusive = $cursor->copy()->endOfWeek();
                $effectiveStart = $weekStart->lt($rangeStart) ? $rangeStart->copy()->startOfDay() : $weekStart;
                $effectiveEndInclusive = $weekEndInclusive->gt($rangeEnd) ? $rangeEnd->copy()->startOfDay() : $weekEndInclusive->copy()->startOfDay();
                $endExclusive = $effectiveEndInclusive->copy()->addDay();

                if ($endExclusive->gt($rangeEndExclusive)) {
                    $endExclusive = $rangeEndExclusive->copy();
                }

                $buckets[] = [
                    'label' => sprintf('%s - %s', $effectiveStart->toDateString(), $effectiveEndInclusive->toDateString()),
                    'period_start' => $effectiveStart->toDateString(),
                    'period_end' => $effectiveEndInclusive->toDateString(),
                    'start' => $effectiveStart,
                    'end_exclusive' => $endExclusive,
                    'baseline_wh' => 0.0,
                    'adaptive_wh' => 0.0,
                ];

                $cursor->addWeek();
            }

            return $buckets;
        }

        if ($period === 'monthly') {
            $cursor = $rangeStart->copy()->startOfMonth();

            while ($cursor->lte($rangeEnd)) {
                $monthStart = $cursor->copy()->startOfMonth();
                $monthEndInclusive = $cursor->copy()->endOfMonth();
                $effectiveStart = $monthStart->lt($rangeStart) ? $rangeStart->copy()->startOfDay() : $monthStart;
                $effectiveEndInclusive = $monthEndInclusive->gt($rangeEnd) ? $rangeEnd->copy()->startOfDay() : $monthEndInclusive->copy()->startOfDay();
                $endExclusive = $effectiveEndInclusive->copy()->addDay();

                if ($endExclusive->gt($rangeEndExclusive)) {
                    $endExclusive = $rangeEndExclusive->copy();
                }

                $buckets[] = [
                    'label' => $cursor->format('Y-m'),
                    'period_start' => $effectiveStart->toDateString(),
                    'period_end' => $effectiveEndInclusive->toDateString(),
                    'start' => $effectiveStart,
                    'end_exclusive' => $endExclusive,
                    'baseline_wh' => 0.0,
                    'adaptive_wh' => 0.0,
                ];

                $cursor->addMonth();
            }

            return $buckets;
        }

        $cursor = $rangeStart->copy()->startOfDay();

        while ($cursor->lte($rangeEnd)) {
            $dayStart = $cursor->copy()->startOfDay();
            $buckets[] = [
                'label' => $dayStart->toDateString(),
                'period_start' => $dayStart->toDateString(),
                'period_end' => $dayStart->toDateString(),
                'start' => $dayStart,
                'end_exclusive' => $dayStart->copy()->addDay(),
                'baseline_wh' => 0.0,
                'adaptive_wh' => 0.0,
            ];

            $cursor->addDay();
        }

        return $buckets;
    }

    /**
     * Load chronological sensor records grouped by lamp_id, preferring SensorReadingHistory with SensorReading fallback.
     *
     * @param  Collection<int, Lamp>  $lamps
     * @return SupportCollection<int, Collection<int, SensorReadingHistory|SensorReading>>
     */
    private function loadBulkChronologicalReadings(
        Collection $lamps,
        CarbonInterface $rangeStart,
        CarbonInterface $rangeEnd,
    ): SupportCollection {
        $lampIds = $lamps->pluck('id')->all();

        $historiesByLamp = SensorReadingHistory::query()
            ->whereIn('lamp_id', $lampIds)
            ->whereBetween('recorded_at', [$rangeStart, $rangeEnd])
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get()
            ->groupBy('lamp_id');

        $missingLampIds = array_values(array_diff($lampIds, $historiesByLamp->keys()->all()));

        if ($missingLampIds === []) {
            return $historiesByLamp;
        }

        $fallbackByLamp = SensorReading::query()
            ->whereIn('lamp_id', $missingLampIds)
            ->whereBetween('recorded_at', [$rangeStart, $rangeEnd])
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get()
            ->groupBy('lamp_id');

        return $historiesByLamp->union($fallbackByLamp);
    }

    /**
     * Recalculate and update an existing EnergyRecap record without creating duplicates (KAN-86 / KF-13).
     */
    public function updateExistingRecap(
        EnergyRecap $recap,
        bool $recalculateFromSensors = true,
        ?float $nominalPowerWatt = null,
        ?float $baselineEnergyKwhOverride = null,
        ?float $tariffPerKwh = null,
        ?string $calculationNotes = null,
    ): EnergyRecap {
        $tariff = $tariffPerKwh ?? (float) $recap->tariff_per_kwh;
        $calculatedAt = now();

        /** @var EnergyRecap $updatedRecap */
        $updatedRecap = DB::transaction(function () use (
            $recap,
            $recalculateFromSensors,
            $nominalPowerWatt,
            $baselineEnergyKwhOverride,
            $tariff,
            $calculationNotes,
            $calculatedAt,
        ): EnergyRecap {
            if ($recalculateFromSensors) {
                $periodStart = $recap->period_start->copy();
                $periodEnd = $recap->period_end->copy();

                if ($recap->lamp_id !== null && $recap->lamp !== null) {
                    $metrics = $this->calculateLampPeriodEnergy(
                        $recap->lamp,
                        $periodStart,
                        $periodEnd,
                        $tariff,
                        $nominalPowerWatt,
                    );
                } else {
                    $lamps = Lamp::query()->orderBy('id')->get();
                    $totalOperatingSeconds = 0;
                    $totalReadingCount = 0;
                    $totalNominalPowerWatt = 0.0;
                    $totalActualWh = 0.0;
                    $totalBaselineWh = 0.0;

                    foreach ($lamps as $lampItem) {
                        $lampMetrics = $this->calculateLampPeriodEnergy(
                            $lampItem,
                            $periodStart,
                            $periodEnd,
                            $tariff,
                            $nominalPowerWatt,
                        );
                        $totalOperatingSeconds += $lampMetrics['operating_seconds'];
                        $totalReadingCount += $lampMetrics['reading_count'];
                        $totalNominalPowerWatt += $lampMetrics['nominal_power_watt'];
                        $totalActualWh += $lampMetrics['actual_energy_wh'];
                        $totalBaselineWh += $lampMetrics['baseline_energy_wh'];
                    }

                    $metrics = $this->buildMetricsPayload(
                        $totalOperatingSeconds,
                        $totalReadingCount,
                        $totalNominalPowerWatt,
                        $totalActualWh,
                        $totalBaselineWh,
                        $tariff,
                    );
                }

                if ($baselineEnergyKwhOverride !== null) {
                    $metrics = $this->buildMetricsPayload(
                        $metrics['operating_seconds'],
                        $metrics['reading_count'],
                        $metrics['nominal_power_watt'],
                        $metrics['actual_energy_wh'],
                        $baselineEnergyKwhOverride * 1000,
                        $tariff,
                    );
                }
            } else {
                $effectiveNominalWatt = $nominalPowerWatt ?? (float) $recap->nominal_power_watt;
                $operatingSeconds = (int) round((float) $recap->operating_hours * 3600);
                $actualEnergyWh = (float) $recap->actual_energy_wh;
                $baselineEnergyWh = $baselineEnergyKwhOverride !== null
                    ? $baselineEnergyKwhOverride * 1000
                    : ($nominalPowerWatt !== null && (float) $recap->operating_hours > 0
                        ? $effectiveNominalWatt * (float) $recap->operating_hours
                        : (float) $recap->baseline_energy_wh);

                $metrics = $this->buildMetricsPayload(
                    $operatingSeconds,
                    (int) $recap->reading_count,
                    $effectiveNominalWatt,
                    $actualEnergyWh,
                    $baselineEnergyWh,
                    $tariff,
                );
            }

            $notes = $calculationNotes !== null && trim($calculationNotes) !== ''
                ? trim($calculationNotes)
                : (string) ($recap->calculation_notes ?? 'Diperbarui ulang melalui modul rekapitulasi energi (KAN-86).');

            $recap->update([
                'operating_minutes' => $metrics['operating_minutes'],
                'operating_hours' => $metrics['operating_hours'],
                'reading_count' => $metrics['reading_count'],
                'nominal_power_watt' => $metrics['nominal_power_watt'],
                'actual_energy_wh' => $metrics['actual_energy_wh'],
                'actual_energy_kwh' => $metrics['actual_energy_kwh'],
                'baseline_energy_wh' => $metrics['baseline_energy_wh'],
                'baseline_energy_kwh' => $metrics['baseline_energy_kwh'],
                'saved_energy_wh' => $metrics['saved_energy_wh'],
                'saved_energy_kwh' => $metrics['saved_energy_kwh'],
                'saving_percentage' => $metrics['saving_percentage'],
                'tariff_per_kwh' => $metrics['tariff_per_kwh'],
                'estimated_cost_actual_idr' => $metrics['estimated_cost_actual_idr'],
                'estimated_cost_baseline_idr' => $metrics['estimated_cost_baseline_idr'],
                'estimated_cost_savings_idr' => $metrics['estimated_cost_savings_idr'],
                'calculation_notes' => $notes,
                'calculated_at' => $calculatedAt,
            ]);

            return $recap->refresh();
        });

        return $updatedRecap->load('lamp');
    }

    /**
     * Load chronological sensor records for a lamp inside a period, preferring SensorReadingHistory with SensorReading fallback.
     *
     * @return Collection<int, SensorReadingHistory|SensorReading>
     */
    private function loadChronologicalReadings(
        Lamp $lamp,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
    ): Collection {
        $histories = SensorReadingHistory::query()
            ->where('lamp_id', $lamp->id)
            ->whereBetween('recorded_at', [$periodStart, $periodEnd])
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get();

        if ($histories->isNotEmpty()) {
            return $histories;
        }

        return SensorReading::query()
            ->where('lamp_id', $lamp->id)
            ->whereBetween('recorded_at', [$periodStart, $periodEnd])
            ->orderBy('recorded_at')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{
     *     operating_seconds: int,
     *     operating_minutes: int,
     *     operating_hours: float,
     *     reading_count: int,
     *     nominal_power_watt: float,
     *     actual_energy_wh: float,
     *     actual_energy_kwh: float,
     *     baseline_energy_wh: float,
     *     baseline_energy_kwh: float,
     *     saved_energy_wh: float,
     *     saved_energy_kwh: float,
     *     saving_percentage: float,
     *     tariff_per_kwh: float,
     *     estimated_cost_actual_idr: float,
     *     estimated_cost_baseline_idr: float,
     *     estimated_cost_savings_idr: float
     * }
     */
    private function buildMetricsPayload(
        int $operatingSeconds,
        int $readingCount,
        float $nominalPowerWatt,
        float $actualEnergyWh,
        float $baselineEnergyWh,
        float $tariffPerKwh,
    ): array {
        $actualKwh = $actualEnergyWh / 1000;
        $baselineKwh = $baselineEnergyWh / 1000;
        $savedWh = $baselineEnergyWh - $actualEnergyWh;
        $savedKwh = $baselineKwh - $actualKwh;
        $savingPercentage = $baselineEnergyWh > 0
            ? (($baselineEnergyWh - $actualEnergyWh) / $baselineEnergyWh) * 100
            : 0.0;

        return [
            'operating_seconds' => $operatingSeconds,
            'operating_minutes' => (int) round($operatingSeconds / 60),
            'operating_hours' => round($operatingSeconds / 3600, 4),
            'reading_count' => $readingCount,
            'nominal_power_watt' => round($nominalPowerWatt, 2),
            'actual_energy_wh' => round($actualEnergyWh, 4),
            'actual_energy_kwh' => round($actualKwh, 6),
            'baseline_energy_wh' => round($baselineEnergyWh, 4),
            'baseline_energy_kwh' => round($baselineKwh, 6),
            'saved_energy_wh' => round($savedWh, 4),
            'saved_energy_kwh' => round($savedKwh, 6),
            'saving_percentage' => round($savingPercentage, 2),
            'tariff_per_kwh' => round($tariffPerKwh, 2),
            'estimated_cost_actual_idr' => round($actualKwh * $tariffPerKwh, 2),
            'estimated_cost_baseline_idr' => round($baselineKwh * $tariffPerKwh, 2),
            'estimated_cost_savings_idr' => round($savedKwh * $tariffPerKwh, 2),
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     */
    private function persistRecap(
        RecapPeriodType $periodType,
        CarbonInterface $periodStart,
        CarbonInterface $periodEnd,
        ?int $lampId,
        string $scopeKey,
        array $metrics,
        CarbonInterface $calculatedAt,
        string $notes,
    ): EnergyRecap {
        return EnergyRecap::updateOrCreate(
            [
                'period_type' => $periodType->value,
                'period_start' => $periodStart->format('Y-m-d H:i:s'),
                'scope_key' => $scopeKey,
            ],
            [
                'lamp_id' => $lampId,
                'period_end' => $periodEnd->format('Y-m-d H:i:s'),
                'operating_minutes' => $metrics['operating_minutes'],
                'operating_hours' => $metrics['operating_hours'],
                'reading_count' => $metrics['reading_count'],
                'nominal_power_watt' => $metrics['nominal_power_watt'],
                'actual_energy_wh' => $metrics['actual_energy_wh'],
                'actual_energy_kwh' => $metrics['actual_energy_kwh'],
                'baseline_energy_wh' => $metrics['baseline_energy_wh'],
                'baseline_energy_kwh' => $metrics['baseline_energy_kwh'],
                'saved_energy_wh' => $metrics['saved_energy_wh'],
                'saved_energy_kwh' => $metrics['saved_energy_kwh'],
                'saving_percentage' => $metrics['saving_percentage'],
                'tariff_per_kwh' => $metrics['tariff_per_kwh'],
                'estimated_cost_actual_idr' => $metrics['estimated_cost_actual_idr'],
                'estimated_cost_baseline_idr' => $metrics['estimated_cost_baseline_idr'],
                'estimated_cost_savings_idr' => $metrics['estimated_cost_savings_idr'],
                'calculation_notes' => $notes,
                'calculated_at' => $calculatedAt,
            ],
        );
    }
}
