<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lamp;
use Illuminate\Support\Facades\Http;

class WsGatewayPushService
{
    /**
     * Push an immediate operational command to a connected ESP32 node via the local WebSocket Gateway.
     */
    public function pushLampCommand(Lamp $lamp, string $source = 'web_command'): bool
    {
        if (! config('services.ws_gateway.enabled', true)) {
            return false;
        }

        $pushUrl = trim((string) config('services.ws_gateway.push_url', ''));
        if ($pushUrl === '' || trim((string) $lamp->controller_device_id) === '') {
            return false;
        }

        $timeout = max(0.5, (float) config('services.ws_gateway.timeout', 1.5));
        $secret = trim((string) config('services.ws_gateway.secret', ''));

        try {
            $request = Http::acceptJson()
                ->asJson()
                ->connectTimeout(min(1.0, $timeout))
                ->timeout($timeout);

            if ($secret !== '') {
                $request = $request->withHeaders(['X-WS-Secret' => $secret]);
            }

            $response = $request->post($pushUrl, [
                'controller_device_id' => $lamp->controller_device_id,
                'lamp_code' => $lamp->lamp_code,
                'power_status' => $lamp->power_status,
                'intensity_percent' => (int) $lamp->intensity_percent,
                'is_active' => (bool) $lamp->is_active,
                'operation_mode' => (string) $lamp->operation_mode,
                'source' => $source,
            ]);

            return $response->successful() && (bool) $response->json('delivered', false);
        } catch (\Throwable) {
            return false;
        }
    }
}
