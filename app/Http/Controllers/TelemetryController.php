<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreTelemetryRequest;
use App\Http\Requests\UpdateLampIntensityRequest;
use App\Http\Requests\UpdateLampPowerStatusRequest;
use App\Http\Resources\LampResource;
use App\Http\Resources\SensorReadingResource;
use App\Models\Lamp;
use App\Services\SmartLightingService;
use App\Services\WsGatewayPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TelemetryController extends Controller
{
    public function __construct(
        public readonly SmartLightingService $lightingService,
        public readonly WsGatewayPushService $wsGatewayPushService,
    ) {}

    /**
     * Ingest sensor reading payload from IoT Gateway (KAN-38 / KF-03).
     */
    public function store(StoreTelemetryRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();

        $lamp = isset($validated['lamp_id'])
            ? Lamp::findOrFail((int) $validated['lamp_id'])
            : Lamp::where('controller_device_id', (string) $validated['controller_device_id'])->firstOrFail();

        $reading = $this->lightingService->ingestGatewayTelemetry($lamp, $validated);
        $detectedFault = $this->lightingService->lastDetectedFaultTicket();

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new SensorReadingResource($reading->load('lamp')))
                ->additional([
                    'meta' => [
                        'fault_detected' => $detectedFault !== null,
                        'fault_ticket' => $detectedFault !== null ? [
                            'id' => $detectedFault->id,
                            'ticket_code' => $detectedFault->ticket_code,
                            'fault_type' => $detectedFault->fault_type,
                            'severity' => $detectedFault->severity,
                            'status' => $detectedFault->status->value,
                        ] : null,
                    ],
                ])
                ->response()
                ->setStatusCode(201);
        }

        $statusMessage = "Data telemetri sensor untuk {$lamp->lamp_code} berhasil disimpan melalui Gateway.";

        if ($detectedFault !== null) {
            $statusMessage .= sprintf(
                ' Indikasi gangguan otomatis terdeteksi (arus %.3f A < ambang normal), tiket %s berhasil dicatat.',
                (float) $reading->current_ampere,
                $detectedFault->ticket_code,
            );
        }

        return redirect()->route('dashboard')
            ->with('status', $statusMessage);
    }

    /**
     * Update lamp ON/OFF status based on ambient light threshold with hysteresis (KAN-44 / KF-04).
     */
    public function updatePowerStatus(
        UpdateLampPowerStatusRequest $request,
        Lamp $lamp,
    ): RedirectResponse|JsonResponse {
        $luxValue = (float) $request->validated('lux_value');
        $requestedStatus = $request->validated('power_status');

        $updatedLamp = $this->lightingService->updateLampPowerStatus(
            $lamp,
            $luxValue,
            $requestedStatus !== null ? (string) $requestedStatus : null,
        );

        $this->wsGatewayPushService->pushLampCommand($updatedLamp, 'power_status');

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new LampResource($updatedLamp->load('operationParameter')))->response();
        }

        return redirect()->route('dashboard')
            ->with('status', "Status lampu {$updatedLamp->lamp_code} diperbarui menjadi {$updatedLamp->power_status} (Lux: {$luxValue}).");
    }

    /**
     * Update adaptive PWM dimming intensity percentage based on activity detection (KAN-45 / KF-05).
     */
    public function updateIntensity(
        UpdateLampIntensityRequest $request,
        Lamp $lamp,
    ): RedirectResponse|JsonResponse {
        $activityDetected = $request->boolean('activity_detected');
        $requestedIntensity = $request->validated('intensity_percent');

        $updatedLamp = $this->lightingService->updateLampAdaptiveIntensity(
            $lamp,
            $activityDetected,
            $requestedIntensity !== null ? (int) $requestedIntensity : null,
        );

        $this->wsGatewayPushService->pushLampCommand($updatedLamp, 'intensity');

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new LampResource($updatedLamp->load('operationParameter')))->response();
        }

        return redirect()->route('dashboard')
            ->with('status', "Intensitas adaptif lampu {$updatedLamp->lamp_code} diatur ke {$updatedLamp->intensity_percent}%.");
    }

    /**
     * Mark a lamp OFFLINE immediately when its WebSocket connection closes (KAN-47).
     */
    public function markOffline(Request $request): JsonResponse
    {
        $secret = trim((string) config('services.ws_gateway.secret', ''));
        if ($secret !== '' && ! hash_equals($secret, (string) $request->header('X-WS-Secret', ''))) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'controller_device_id' => ['required', 'string', 'exists:lamps,controller_device_id'],
        ]);

        $lamp = Lamp::query()
            ->where('controller_device_id', (string) $validated['controller_device_id'])
            ->firstOrFail();

        $lamp->update(['connectivity_status' => 'OFFLINE']);

        return response()->json([
            'ok' => true,
            'controller_device_id' => $lamp->controller_device_id,
            'connectivity_status' => $lamp->connectivity_status,
        ]);
    }
}
