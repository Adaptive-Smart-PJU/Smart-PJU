<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RecapPeriodType;
use App\Http\Requests\StoreEnergyRecapRequest;
use App\Http\Requests\UpdateEnergyRecapRequest;
use App\Http\Resources\EnergyRecapResource;
use App\Models\EnergyRecap;
use App\Models\Lamp;
use App\Services\EnergyCalculationService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EnergyRecapController extends Controller
{
    public function __construct(
        public readonly EnergyCalculationService $energyCalculationService,
    ) {}

    /**
     * List persisted periodic energy recaps (KAN-56 / KAN-86 / KF-13).
     */
    public function index(Request $request): View|JsonResponse
    {
        $periodType = strtoupper($request->string('period_type')->trim()->toString());
        $scope = strtoupper($request->string('scope')->trim()->toString());
        $lampId = $request->input('lamp_id');

        $query = EnergyRecap::query()
            ->with('lamp')
            ->orderByDesc('period_start')
            ->orderBy('scope_key');

        if ($periodType !== '' && RecapPeriodType::tryFrom($periodType) !== null) {
            $query->where('period_type', $periodType);
        }

        if ($scope === 'ALL') {
            $query->aggregate();
        } elseif ($lampId !== null && $lampId !== '') {
            $query->where('lamp_id', (int) $lampId);
        }

        $recaps = $query->get();

        if ($request->expectsJson() || $request->is('api/*')) {
            return EnergyRecapResource::collection($recaps)
                ->additional([
                    'meta' => [
                        'total_records' => $recaps->count(),
                    ],
                ])
                ->response();
        }

        return view('energy-recaps.index', [
            'recaps' => $recaps,
            'lamps' => Lamp::query()->orderBy('lamp_code')->get(),
            'filters' => [
                'period_type' => $periodType,
                'scope' => $scope,
                'lamp_id' => $lampId !== null ? (string) $lampId : '',
            ],
        ]);
    }

    /**
     * Calculate and store daily/monthly energy recapitulation records into database (KAN-56 / KF-13).
     */
    public function store(StoreEnergyRecapRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $periodType = RecapPeriodType::from((string) $validated['period_type']);
        $periodDate = Carbon::parse((string) $validated['period_date']);
        $lamp = isset($validated['lamp_id']) ? Lamp::query()->findOrFail((int) $validated['lamp_id']) : null;
        $tariff = isset($validated['tariff_per_kwh']) ? (float) $validated['tariff_per_kwh'] : null;

        $recaps = $this->energyCalculationService->recalculateAndStore($periodType, $periodDate, $lamp, $tariff);

        return EnergyRecapResource::collection($recaps)
            ->additional([
                'meta' => [
                    'period_type' => $periodType->value,
                    'period_date' => $periodDate->format('Y-m-d'),
                    'stored_count' => $recaps->count(),
                ],
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Recalculate and update an existing periodic energy recap record (KAN-86 / KF-13).
     */
    public function update(UpdateEnergyRecapRequest $request, EnergyRecap $energyRecap): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $recalculateFromSensors = $request->has('recalculate_from_sensors')
            ? $request->boolean('recalculate_from_sensors')
            : true;
        $nominalPowerWatt = isset($validated['nominal_power_watt']) ? (float) $validated['nominal_power_watt'] : null;
        $baselineEnergyKwh = isset($validated['baseline_energy_kwh']) ? (float) $validated['baseline_energy_kwh'] : null;
        $tariffPerKwh = isset($validated['tariff_per_kwh']) ? (float) $validated['tariff_per_kwh'] : null;
        $calculationNotes = isset($validated['calculation_notes']) ? (string) $validated['calculation_notes'] : null;

        $updatedRecap = $this->energyCalculationService->updateExistingRecap(
            $energyRecap,
            $recalculateFromSensors,
            $nominalPowerWatt,
            $baselineEnergyKwh,
            $tariffPerKwh,
            $calculationNotes,
        );

        $statusMessage = $updatedRecap->reading_count === 0 && $recalculateFromSensors
            ? "Rekapitulasi energi {$updatedRecap->scope_key} berhasil diperbarui (catatan: belum ada data sensor pada periode ini)."
            : "Rekapitulasi energi {$updatedRecap->scope_key} berhasil dihitung ulang dan diperbarui.";

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new EnergyRecapResource($updatedRecap))
                ->additional([
                    'meta' => [
                        'message' => $statusMessage,
                    ],
                ])
                ->response();
        }

        return redirect()
            ->route('energy-recaps.index')
            ->with('status', $statusMessage);
    }
}
