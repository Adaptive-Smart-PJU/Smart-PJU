<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RecapPeriodType;
use App\Http\Requests\EnergyRecapQueryRequest;
use App\Http\Requests\StoreEnergyRecapRequest;
use App\Http\Resources\EnergyRecapResource;
use App\Models\EnergyRecap;
use App\Models\Lamp;
use App\Services\EnergyCalculationService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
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
     * Display the energy savings & consumption recap page or return persisted recaps as JSON (KAN-56, KAN-57 / KF-13).
     */
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson() && ! $request->is('api/*')) {
            $lamps = Lamp::query()
                ->orderBy('lamp_code')
                ->orderBy('id')
                ->get(['id', 'lamp_code', 'name', 'nominal_power_watt']);

            return view('energy-recaps.index', [
                'lamps' => $lamps,
            ]);
        }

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

        return EnergyRecapResource::collection($recaps)
            ->additional([
                'meta' => [
                    'total_records' => $recaps->count(),
                ],
            ])
            ->response();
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
}
