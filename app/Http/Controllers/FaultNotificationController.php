<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FaultType;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Http\Requests\IndexFaultNotificationRequest;
use App\Http\Resources\FaultNotificationResource;
use App\Models\FaultNotificationLog;
use App\Services\FaultNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

class FaultNotificationController extends Controller
{
    public function __construct(
        public readonly FaultNotificationService $faultNotificationService,
    ) {}

    /**
     * Display the prioritized list of incoming fault notifications for technicians (KAN-49 / KF-10).
     */
    public function index(IndexFaultNotificationRequest $request): View|JsonResponse
    {
        ['filters' => $filters, 'notifications' => $notifications, 'summary' => $summary] = $this->resolveNotificationData($request);

        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->jsonResponse($notifications, $summary);
        }

        return view('fault-notifications.index', [
            'notifications' => $notifications,
            'summary' => $summary,
            'filters' => [
                'search' => (string) ($filters['search'] ?? ''),
                'severity' => (string) ($filters['severity'] ?? ''),
                'fault_type' => (string) ($filters['fault_type'] ?? ''),
                'ticket_status' => (string) ($filters['ticket_status'] ?? ''),
                'notification_status' => (string) ($filters['notification_status'] ?? ''),
            ],
            'faultTypes' => FaultType::cases(),
            'ticketStatuses' => TicketStatus::cases(),
            'notificationStatuses' => NotificationStatus::cases(),
        ]);
    }

    /**
     * Return incoming fault notifications as JSON payload (KAN-49 / KF-10).
     */
    public function data(IndexFaultNotificationRequest $request): JsonResponse
    {
        ['notifications' => $notifications, 'summary' => $summary] = $this->resolveNotificationData($request);

        return $this->jsonResponse($notifications, $summary);
    }

    /**
     * @return array{
     *     filters: array<string, mixed>,
     *     notifications: Collection<int, FaultNotificationLog>,
     *     summary: array{total: int, unresolved: int, critical_high: int, open: int, in_progress: int, sent: int, failed: int}
     * }
     */
    private function resolveNotificationData(IndexFaultNotificationRequest $request): array
    {
        $filters = $request->safe()->only([
            'search',
            'severity',
            'fault_type',
            'ticket_status',
            'notification_status',
        ]);

        return [
            'filters' => $filters,
            'notifications' => $this->faultNotificationService->listForTechnician($filters),
            'summary' => $this->faultNotificationService->technicianSummary(),
        ];
    }

    /**
     * @param  Collection<int, FaultNotificationLog>  $notifications
     * @param  array{total: int, unresolved: int, critical_high: int, open: int, in_progress: int, sent: int, failed: int}  $summary
     */
    private function jsonResponse(Collection $notifications, array $summary): JsonResponse
    {
        return FaultNotificationResource::collection($notifications)
            ->additional(['meta' => $summary])
            ->response();
    }
}
