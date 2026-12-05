<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LampFaultDetected;
use App\Services\FaultNotificationService;

class SendFaultNotification
{
    public function __construct(
        public readonly FaultNotificationService $notificationService,
    ) {}

    /**
     * Deliver the fault alert to the technician group immediately (KAN-48 / KF-10).
     */
    public function handle(LampFaultDetected $event): void
    {
        $this->notificationService->send($event->faultTicket);
    }
}
