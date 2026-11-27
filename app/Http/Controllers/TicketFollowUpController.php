<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketFollowUpRequest;
use App\Models\FaultTicket;
use App\Models\TicketFollowUp;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TicketFollowUpController extends Controller
{
    /**
     * Display a list of unresolved fault tickets for the technician (KAN-52).
     */
    public function index(): View
    {
        $tickets = FaultTicket::query()
            ->with(['lamp', 'assignee', 'latestFollowUp'])
            ->unresolved()
            ->orderByDesc('detected_at')
            ->orderByDesc('id')
            ->get();

        return view('fault-tickets.index', [
            'tickets' => $tickets,
        ]);
    }

    /**
     * Show a fault ticket detail with follow-up history and input form (KAN-52).
     */
    public function show(FaultTicket $faultTicket): View
    {
        $faultTicket->load([
            'lamp',
            'reporter',
            'assignee',
            'followUps.technician',
        ]);

        return view('fault-tickets.show', [
            'ticket' => $faultTicket,
        ]);
    }

    /**
     * Store a new follow-up note from the technician (KAN-52).
     */
    public function store(StoreTicketFollowUpRequest $request, FaultTicket $faultTicket): RedirectResponse
    {
        $validated = $request->safe()->only([
            'inspection_result',
            'repair_action',
            'replaced_components',
            'inspected_at',
        ]);

        $validated['fault_ticket_id'] = $faultTicket->id;
        $validated['technician_id'] = $request->user()->id;
        $validated['status_after'] = TicketStatus::InProgress;

        TicketFollowUp::create($validated);

        if ($faultTicket->status === TicketStatus::Open) {
            $faultTicket->update(['status' => TicketStatus::InProgress]);
        }

        return redirect()
            ->route('fault-tickets.show', $faultTicket)
            ->with('status', 'Catatan tindak lanjut berhasil disimpan.');
    }
}
