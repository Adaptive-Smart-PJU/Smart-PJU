<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\LampResource;
use App\Models\Lamp;
use App\Models\OperationParameter;
use App\Models\SensorReading;
use App\Services\DeviceConnectivityService;
use App\Services\FaultNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        public readonly FaultNotificationService $faultNotificationService,
        public readonly DeviceConnectivityService $deviceConnectivityService,
    ) {}

    public function index(Request $request): View
    {
        $this->deviceConnectivityService->markStaleLampsOffline();
        $search = $request->string('search')->trim()->toString();

        $lampsQuery = Lamp::query()
            ->with(['operationParameter', 'latestReading'])
            ->withCount(['faultTickets as unresolved_fault_tickets_count' => fn ($query) => $query->unresolved()])
            ->orderBy('lamp_code')
            ->orderBy('id');

        if ($search !== '') {
            $lampsQuery->where(function ($query) use ($search): void {
                $query->where('lamp_code', 'like', '%'.$search.'%')
                    ->orWhere('name', 'like', '%'.$search.'%')
                    ->orWhere('location', 'like', '%'.$search.'%')
                    ->orWhere('controller_device_id', 'like', '%'.$search.'%');
            });
        }

        $lamps = $lampsQuery->get();

        $allLamps = Lamp::query()
            ->with(['operationParameter', 'latestReading'])
            ->withCount(['faultTickets as unresolved_fault_tickets_count' => fn ($query) => $query->unresolved()])
            ->orderBy('lamp_code')
            ->orderBy('id')
            ->get();

        $operationParameters = OperationParameter::query()
            ->with('lamp')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $recentReadings = SensorReading::query()
            ->with('lamp')
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $stats = [
            'total_lamps' => $allLamps->count(),
            'active_lamps' => $allLamps->where('is_active', true)->count(),
            'lamps_on' => $allLamps->where('power_status', 'ON')->count(),
            'lamps_dimmed' => $allLamps->where('power_status', 'ON')->where('intensity_percent', '<', 100)->count(),
            'lamps_online' => $allLamps->where('connectivity_status', 'ONLINE')->count(),
            'lamps_offline' => $allLamps->where('connectivity_status', 'OFFLINE')->count(),
            'total_power_watt' => round((float) $allLamps->sum('power_watt'), 2),
        ];

        $isTeknisi = $request->user()?->isTeknisi() ?? false;
        $faultNotifications = $isTeknisi
            ? $this->faultNotificationService->listForTechnician([], 6)
            : new Collection;
        $faultNotificationSummary = $isTeknisi
            ? $this->faultNotificationService->technicianSummary()
            : null;

        return view('dashboard.index', [
            'lamps' => $lamps,
            'allLamps' => $allLamps,
            'operationParameters' => $operationParameters,
            'recentReadings' => $recentReadings,
            'stats' => $stats,
            'search' => $search,
            'faultNotifications' => $faultNotifications,
            'faultNotificationSummary' => $faultNotificationSummary,
        ]);
    }

    /**
     * Real-time monitoring & GIS map data endpoint (KAN-39 / KAN-98 / KF-07).
     */
    public function monitoringStatus(): JsonResponse
    {
        $this->deviceConnectivityService->markStaleLampsOffline();

        $lamps = Lamp::query()
            ->with(['operationParameter', 'latestReading'])
            ->withCount(['faultTickets as unresolved_fault_tickets_count' => fn ($query) => $query->unresolved()])
            ->orderBy('lamp_code')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => LampResource::collection($lamps),
            'meta' => [
                'total_lamps' => $lamps->count(),
                'active_lamps' => $lamps->where('is_active', true)->count(),
                'lamps_on' => $lamps->where('power_status', 'ON')->count(),
                'lamps_dimmed' => $lamps->where('power_status', 'ON')->where('intensity_percent', '<', 100)->count(),
                'lamps_online' => $lamps->where('connectivity_status', 'ONLINE')->count(),
                'lamps_offline' => $lamps->where('connectivity_status', 'OFFLINE')->count(),
                'total_power_watt' => round((float) $lamps->sum('power_watt'), 2),
                'timestamp' => now()->toIso8601String(),
            ],
        ]);
    }
}
