<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Events\LampFaultDetected;
use App\Http\Requests\StoreFaultTicketRequest;
use App\Models\FaultTicket;
use App\Models\Lamp;
use Illuminate\Http\RedirectResponse;

class FaultTicketController extends Controller
{
    /**
     * Record a lamp fault and instantly notify the technician group (KAN-48 / KF-10).
     */
    public function store(StoreFaultTicketRequest $request, Lamp $lamp): RedirectResponse
    {
        $validated = $request->safe()->only([
            'fault_type',
            'severity',
            'title',
            'description',
            'detected_at',
        ]);

        $faultTicket = FaultTicket::create([
            ...$validated,
            'ticket_code' => FaultTicket::generateTicketCode(),
            'lamp_id' => $lamp->id,
            'reported_by' => $request->user()->id,
            'status' => TicketStatus::Open,
            'detected_at' => $validated['detected_at'] ?? now(),
        ]);

        LampFaultDetected::dispatch($faultTicket);

        $notificationLog = $faultTicket->latestNotificationLog()->first();

        $statusMessage = "Gangguan {$faultTicket->ticket_code} pada lampu {$lamp->lamp_code} berhasil dicatat.";

        if ($notificationLog !== null) {
            $statusMessage .= $notificationLog->wasSent()
                ? " Notifikasi terkirim ke grup teknisi via {$notificationLog->channel->label()}."
                : " Namun notifikasi ke grup teknisi gagal dikirim: {$notificationLog->error_message}";
        }

        return redirect()
            ->route('lamps.show', $lamp)
            ->with('status', $statusMessage);
    }
}
