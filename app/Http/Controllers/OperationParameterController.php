<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreOperationParameterRequest;
use App\Http\Requests\UpdateOperationParameterRequest;
use App\Http\Resources\OperationParameterResource;
use App\Models\ConfigurationLog;
use App\Models\OperationParameter;
use App\Services\SmartLightingService;
use App\Services\WsGatewayPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OperationParameterController extends Controller
{
    public function __construct(
        public readonly SmartLightingService $lightingService,
        public readonly WsGatewayPushService $wsGatewayPushService,
    ) {}

    /**
     * Get list of active operation parameters (KAN-41).
     */
    public function index(): JsonResponse
    {
        $parameters = OperationParameter::query()
            ->with('lamp')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return OperationParameterResource::collection($parameters)->response();
    }

    /**
     * Show detail of an active operation parameter profile (KAN-41).
     */
    public function show(OperationParameter $operationParameter): JsonResponse
    {
        return (new OperationParameterResource($operationParameter->load('lamp')))->response();
    }

    /**
     * Create a new operation parameter profile for a lamp (KAN-40).
     */
    public function store(StoreOperationParameterRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->safe()->only([
            'lamp_id',
            'profile_name',
            'lux_threshold',
            'hysteresis_lux',
            'dim_intensity_percent',
            'bright_intensity_percent',
            'energy_saving_start_time',
            'energy_saving_end_time',
        ]);

        $existingParameter = OperationParameter::where('lamp_id', $validated['lamp_id'])->first();
        $previousValues = $existingParameter !== null
            ? $this->extractParameterSnapshot($existingParameter)
            : null;

        $parameter = OperationParameter::updateOrCreate(
            ['lamp_id' => $validated['lamp_id']],
            array_merge($validated, [
                'is_custom' => true,
                'is_active' => true,
                'synced_to_gateway_at' => now(),
            ]),
        );

        $this->recordConfigurationLog(
            $parameter,
            $existingParameter !== null ? 'updated' : 'created',
            $request->user()?->id,
            $previousValues,
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new OperationParameterResource($parameter))
                ->response()
                ->setStatusCode(201);
        }

        return redirect()->route('dashboard')
            ->with('status', "Profil parameter operasi '{$parameter->profile_name}' berhasil ditambahkan.");
    }

    /**
     * Update operation parameter profile and sync to Gateway (KAN-42).
     */
    public function update(
        UpdateOperationParameterRequest $request,
        OperationParameter $operationParameter,
    ): RedirectResponse|JsonResponse {
        $validated = $request->safe()->only([
            'profile_name',
            'lux_threshold',
            'hysteresis_lux',
            'dim_intensity_percent',
            'bright_intensity_percent',
            'energy_saving_start_time',
            'energy_saving_end_time',
        ]);

        $previousValues = $this->extractParameterSnapshot($operationParameter);

        $operationParameter->update(array_merge($validated, [
            'is_custom' => true,
            'synced_to_gateway_at' => now(),
        ]));

        $this->recordConfigurationLog(
            $operationParameter->refresh(),
            'updated',
            $request->user()?->id,
            $previousValues,
        );

        if ($operationParameter->lamp !== null) {
            $this->wsGatewayPushService->pushLampCommand($operationParameter->lamp, 'parameter_sync');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new OperationParameterResource($operationParameter->refresh()))->response();
        }

        return redirect()->route('dashboard')
            ->with('status', "Parameter operasi '{$operationParameter->profile_name}' berhasil diperbarui & disinkronkan ke Gateway.");
    }

    /**
     * Reset or delete custom operation parameter profile back to safe defaults (KAN-43).
     */
    public function destroy(
        Request $request,
        OperationParameter $operationParameter,
    ): RedirectResponse|JsonResponse {
        if (! $request->user()?->isPengelola()) {
            abort(403, 'Akses ditolak untuk peran Anda.');
        }

        $previousValues = $this->extractParameterSnapshot($operationParameter);
        $resetParameter = $this->lightingService->resetOperationParameterToDefault($operationParameter);

        $this->recordConfigurationLog(
            $resetParameter,
            'reset_to_default',
            $request->user()?->id,
            $previousValues,
        );

        if ($resetParameter->lamp !== null) {
            $this->wsGatewayPushService->pushLampCommand($resetParameter->lamp, 'parameter_sync');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new OperationParameterResource($resetParameter))->response();
        }

        return redirect()->route('dashboard')
            ->with('status', 'Profil parameter operasi kustom telah direset ke nilai bawaan yang aman.');
    }

    /**
     * @return array<string, mixed>
     */
    private function extractParameterSnapshot(OperationParameter $parameter): array
    {
        return $parameter->only([
            'profile_name',
            'lux_threshold',
            'hysteresis_lux',
            'dim_intensity_percent',
            'bright_intensity_percent',
            'energy_saving_start_time',
            'energy_saving_end_time',
            'is_custom',
            'is_active',
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $previousValues
     */
    private function recordConfigurationLog(
        OperationParameter $parameter,
        string $action,
        ?int $userId,
        ?array $previousValues = null,
    ): void {
        $newValues = $this->extractParameterSnapshot($parameter);

        $summary = sprintf(
            'Ambang Lux: %s lx (Histeresis: %s lx), Redup: %d%%, Terang: %d%%, Hemat Energi: %s–%s',
            $parameter->lux_threshold,
            $parameter->hysteresis_lux,
            $parameter->dim_intensity_percent,
            $parameter->bright_intensity_percent,
            $parameter->energy_saving_start_time,
            $parameter->energy_saving_end_time,
        );

        ConfigurationLog::create([
            'lamp_id' => $parameter->lamp_id,
            'operation_parameter_id' => $parameter->id,
            'user_id' => $userId,
            'action' => $action,
            'profile_name' => $parameter->profile_name,
            'summary' => $summary,
            'previous_values' => $previousValues,
            'new_values' => $newValues,
            'recorded_at' => now(),
        ]);
    }
}
