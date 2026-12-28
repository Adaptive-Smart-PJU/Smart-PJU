<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FaultType;
use App\Enums\TicketStatus;
use App\Http\Requests\IndexFaultTicketRequest;
use App\Http\Requests\StoreTicketFollowUpRequest;
use App\Http\Requests\UpdateFaultTicketStatusRequest;
use App\Http\Requests\UpdateTicketFollowUpRequest;
use App\Http\Resources\FaultTicketResource;
use App\Models\FaultTicket;
use App\Models\TicketFollowUp;
use App\Services\FaultTicketQueryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketFollowUpController extends Controller
{
    public function __construct(
        public readonly FaultTicketQueryService $ticketQueryService,
    ) {}

    /**
     * Display fault tickets with filtering and handling progress for the technician (KAN-52, KAN-53).
     */
    public function index(IndexFaultTicketRequest $request): View|JsonResponse
    {
        $filters = $request->safe()->only([
            'search',
            'status',
            'severity',
            'fault_type',
            'lamp_id',
        ]);

        $tickets = $this->ticketQueryService->listForTechnician($filters);
        $summary = $this->ticketQueryService->summary();

        if ($request->expectsJson() || $request->is('api/*')) {
            return FaultTicketResource::collection($tickets)
                ->additional(['meta' => $summary])
                ->response();
        }

        return view('fault-tickets.index', [
            'tickets' => $tickets,
            'summary' => $summary,
            'filters' => [
                'search' => (string) ($filters['search'] ?? ''),
                'status' => (string) ($filters['status'] ?? ''),
                'severity' => (string) ($filters['severity'] ?? ''),
                'fault_type' => (string) ($filters['fault_type'] ?? ''),
                'lamp_id' => $filters['lamp_id'] ?? '',
            ],
            'ticketStatuses' => TicketStatus::cases(),
            'faultTypes' => FaultType::cases(),
        ]);
    }

    /**
     * Show a fault ticket detail with follow-up history and input form (KAN-52, KAN-53).
     */
    public function show(Request $request, FaultTicket $faultTicket): View|JsonResponse
    {
        $faultTicket->load([
            'lamp',
            'reporter',
            'assignee',
            'latestFollowUp.technician',
            'followUps.technician',
        ]);
        $faultTicket->loadCount('followUps');

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new FaultTicketResource($faultTicket))->response();
        }

        return view('fault-tickets.show', [
            'ticket' => $faultTicket,
        ]);
    }

    /**
     * Store a new follow-up note from the technician (KAN-52, KAN-54).
     */
    public function store(StoreTicketFollowUpRequest $request, FaultTicket $faultTicket): RedirectResponse
    {
        $validated = $request->safe()->only([
            'inspection_result',
            'repair_action',
            'replaced_components',
            'inspected_at',
        ]);

        $statusAfter = isset($request->validated()['status_after'])
            ? TicketStatus::from((string) $request->validated('status_after'))
            : TicketStatus::InProgress;

        $validated['fault_ticket_id'] = $faultTicket->id;
        $validated['technician_id'] = $request->user()->id;
        $validated['status_after'] = $statusAfter;

        DB::transaction(function () use ($faultTicket, $validated, $statusAfter, $request): void {
            TicketFollowUp::create($validated);

            if ($statusAfter === TicketStatus::Resolved) {
                $faultTicket->update([
                    'status' => TicketStatus::Resolved,
                    'resolved_at' => $faultTicket->resolved_at ?? now(),
                    'assigned_to' => $faultTicket->assigned_to ?? $request->user()->id,
                ]);
            } elseif ($faultTicket->status === TicketStatus::Open) {
                $faultTicket->update([
                    'status' => TicketStatus::InProgress,
                    'assigned_to' => $faultTicket->assigned_to ?? $request->user()->id,
                ]);
            }
        });

        return redirect()
            ->route('fault-tickets.show', $faultTicket)
            ->with('status', $statusAfter === TicketStatus::Resolved
                ? "Catatan tindak lanjut disimpan & tiket {$faultTicket->ticket_code} ditandai selesai (Resolved)."
                : 'Catatan tindak lanjut berhasil disimpan.');
    }

    /**
     * Update fault ticket handling status between Open / In Progress / Resolved (KAN-54).
     */
    public function updateStatus(UpdateFaultTicketStatusRequest $request, FaultTicket $faultTicket): RedirectResponse|JsonResponse
    {
        $newStatus = TicketStatus::from((string) $request->validated('status'));
        $resolutionNote = trim((string) ($request->validated('resolution_note') ?? ''));

        DB::transaction(function () use ($faultTicket, $newStatus, $resolutionNote, $request): void {
            $faultTicket->update([
                'status' => $newStatus,
                'assigned_to' => $faultTicket->assigned_to ?? $request->user()->id,
                'resolved_at' => $newStatus === TicketStatus::Resolved ? ($faultTicket->resolved_at ?? now()) : null,
            ]);

            if ($resolutionNote !== '') {
                TicketFollowUp::create([
                    'fault_ticket_id' => $faultTicket->id,
                    'technician_id' => $request->user()->id,
                    'inspection_result' => $resolutionNote,
                    'status_after' => $newStatus,
                    'inspected_at' => now(),
                ]);
            }
        });

        $message = "Status tiket {$faultTicket->ticket_code} berhasil diperbarui menjadi {$newStatus->label()}.";

        if ($request->expectsJson() || $request->is('api/*')) {
            return (new FaultTicketResource($faultTicket->fresh()->load(['lamp', 'reporter', 'assignee', 'latestFollowUp.technician'])))
                ->additional(['meta' => ['message' => $message]])
                ->response();
        }

        return redirect()
            ->route('fault-tickets.show', $faultTicket)
            ->with('status', $message);
    }

    /**
     * Update an existing technician follow-up note (KAN-54).
     */
    public function update(
        UpdateTicketFollowUpRequest $request,
        FaultTicket $faultTicket,
        TicketFollowUp $followUp,
    ): RedirectResponse|JsonResponse {
        abort_if(
            $followUp->technician_id !== null && $followUp->technician_id !== $request->user()->id,
            403,
            'Anda hanya dapat mengubah catatan tindak lanjut yang Anda buat sendiri.',
        );

        $validated = $request->safe()->only([
            'inspection_result',
            'repair_action',
            'replaced_components',
            'inspected_at',
        ]);

        $statusAfterInput = $request->validated('status_after');
        $statusAfter = $statusAfterInput !== null ? TicketStatus::from((string) $statusAfterInput) : null;

        if ($statusAfter !== null) {
            $validated['status_after'] = $statusAfter;
        }

        DB::transaction(function () use ($faultTicket, $followUp, $validated, $statusAfter, $request): void {
            $followUp->update($validated);

            if ($statusAfter !== null) {
                if ($statusAfter === TicketStatus::Resolved) {
                    $faultTicket->update([
                        'status' => TicketStatus::Resolved,
                        'resolved_at' => $faultTicket->resolved_at ?? now(),
                        'assigned_to' => $faultTicket->assigned_to ?? $request->user()->id,
                    ]);
                } elseif ($statusAfter === TicketStatus::InProgress) {
                    $faultTicket->update([
                        'status' => TicketStatus::InProgress,
                        'resolved_at' => null,
                        'assigned_to' => $faultTicket->assigned_to ?? $request->user()->id,
                    ]);
                } elseif ($statusAfter === TicketStatus::Open) {
                    $faultTicket->update([
                        'status' => TicketStatus::Open,
                        'resolved_at' => null,
                    ]);
                }
            }
        });

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Catatan tindak lanjut berhasil diperbarui.',
                'ticket_status' => $faultTicket->fresh()->status->value,
                'follow_up' => $followUp->fresh(),
            ]);
        }

        return redirect()
            ->route('fault-tickets.show', $faultTicket)
            ->with('status', 'Catatan tindak lanjut berhasil diperbarui.');
    }

    /**
     * Delete an erroneous follow-up note from the technician (KAN-55).
     */
    public function destroy(
        Request $request,
        FaultTicket $faultTicket,
        TicketFollowUp $followUp,
    ): RedirectResponse|JsonResponse {
        if ($faultTicket->status === TicketStatus::Resolved) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Catatan tindak lanjut pada tiket yang sudah selesai tidak dapat dihapus.',
                ], 422);
            }

            return redirect()
                ->route('fault-tickets.show', $faultTicket)
                ->withErrors([
                    'follow_up' => 'Catatan tindak lanjut pada tiket yang sudah selesai tidak dapat dihapus.',
                ]);
        }

        abort_if(
            $followUp->technician_id !== null && $followUp->technician_id !== $request->user()->id,
            403,
            'Anda hanya dapat menghapus catatan tindak lanjut yang Anda buat sendiri.',
        );

        DB::transaction(function () use ($faultTicket, $followUp): void {
            $followUp->delete();

            if ($faultTicket->status === TicketStatus::InProgress && $faultTicket->followUps()->doesntExist()) {
                $faultTicket->update(['status' => TicketStatus::Open]);
            }
        });

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Catatan tindak lanjut berhasil dihapus.',
                'ticket_status' => $faultTicket->fresh()->status->value,
            ]);
        }

        return redirect()
            ->route('fault-tickets.show', $faultTicket)
            ->with('status', 'Catatan tindak lanjut berhasil dihapus.');
    }
}
