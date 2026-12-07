<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\FaultTicket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class FaultTicketQueryService
{
    /**
     * Retrieve fault tickets with filtering and follow-up progress for technicians (KAN-53 / KF-12).
     *
     * @param  array{search?: ?string, status?: ?string, severity?: ?string, fault_type?: ?string, lamp_id?: int|string|null}  $filters
     * @return Collection<int, FaultTicket>
     */
    public function listForTechnician(array $filters = []): Collection
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $status = trim((string) ($filters['status'] ?? ''));
        $severity = trim((string) ($filters['severity'] ?? ''));
        $faultType = trim((string) ($filters['fault_type'] ?? ''));
        $lampId = $filters['lamp_id'] ?? null;

        $query = FaultTicket::query()
            ->select('fault_tickets.*')
            ->join('lamps', 'lamps.id', '=', 'fault_tickets.lamp_id')
            ->with(['lamp', 'reporter', 'assignee', 'latestFollowUp.technician'])
            ->withCount('followUps');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('fault_tickets.ticket_code', 'like', '%'.$search.'%')
                    ->orWhere('fault_tickets.title', 'like', '%'.$search.'%')
                    ->orWhere('lamps.lamp_code', 'like', '%'.$search.'%')
                    ->orWhere('lamps.name', 'like', '%'.$search.'%')
                    ->orWhere('lamps.location', 'like', '%'.$search.'%');
            });
        }

        if ($status !== '') {
            $query->where('fault_tickets.status', $status);
        }

        if ($severity !== '') {
            $query->where('fault_tickets.severity', $severity);
        }

        if ($faultType !== '') {
            $query->where('fault_tickets.fault_type', $faultType);
        }

        if ($lampId !== null && $lampId !== '') {
            $query->where('fault_tickets.lamp_id', (int) $lampId);
        }

        return $query
            ->orderByRaw("CASE fault_tickets.status WHEN 'RESOLVED' THEN 1 ELSE 0 END ASC")
            ->orderByRaw('COALESCE(fault_tickets.detected_at, fault_tickets.created_at) DESC')
            ->orderByDesc('fault_tickets.id')
            ->get();
    }

    /**
     * Summarize fault ticket counts across statuses for technician overview (KAN-53).
     *
     * @return array{total: int, open: int, in_progress: int, resolved: int, unresolved: int}
     */
    public function summary(): array
    {
        $row = FaultTicket::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as open_count', [TicketStatus::Open->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress_count', [TicketStatus::InProgress->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as resolved_count', [TicketStatus::Resolved->value])
            ->selectRaw('SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as unresolved_count', [
                TicketStatus::Open->value,
                TicketStatus::InProgress->value,
            ])
            ->first();

        return [
            'total' => (int) ($row?->total ?? 0),
            'open' => (int) ($row?->open_count ?? 0),
            'in_progress' => (int) ($row?->in_progress_count ?? 0),
            'resolved' => (int) ($row?->resolved_count ?? 0),
            'unresolved' => (int) ($row?->unresolved_count ?? 0),
        ];
    }
}
