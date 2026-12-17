<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RecapPeriodType;
use App\Http\Requests\EnergyRecapQueryRequest;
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
     * Get energy consumption recap & adaptive savings estimation for reporting/charts (KAN-57 / KF-13).
     */
    public function recap(EnergyRecapQueryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $period = (string) ($validated['period'] ?? 'daily');
        $startDate = isset($validated['start_date']) ? Carbon::parse((string) $validated['start_date']) : null;
        $endDate = isset($validated['end_date']) ? Carbon::parse((string) $validated['end_date']) : null;
        $lamp = isset($validated['lamp_id']) ? Lamp::query()->findOrFail((int) $validated['lamp_id']) : null;

        $report = $this->energyCalculationService->generateEnergyRecapReport(
            $period,
            $startDate,
            $endDate,
            $lamp,
        );

        return response()->json($report);
    }

    /**
     * Display energy recap dashboard page or list persisted periodic energy recaps as JSON (KAN-56 / KAN-57 / KAN-86 / KAN-87 / KF-13).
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
            'lamps' => Lamp::query()->orderBy('lamp_code')->orderBy('id')->get(),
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

    /**
     * Delete invalid, corrupt, or duplicate periodic energy recap record (KAN-87).
     */
    public function destroy(Request $request, EnergyRecap $energyRecap): RedirectResponse|JsonResponse
    {
        if (! $request->user()?->isPengelola()) {
            abort(403, 'Akses ditolak untuk peran Anda.');
        }

        $recapId = $energyRecap->id;
        $scopeKey = $energyRecap->scope_key;
        $energyRecap->delete();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => "Data rekapitulasi energi #{$recapId} ({$scopeKey}) berhasil dihapus.",
                'deleted_id' => $recapId,
            ]);
        }

        return redirect()->route('energy-recaps.index')
            ->with('status', "Data rekapitulasi energi #{$recapId} ({$scopeKey}) berhasil dihapus.");
    }
}
