<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\FaultType;
use App\Models\FaultTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FaultTicket
 */
class FaultTicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $faultType = FaultType::tryFrom((string) $this->fault_type);

        return [
            'id' => $this->id,
            'ticket_code' => $this->ticket_code,
            'fault_type' => $this->fault_type,
            'fault_type_label' => $faultType?->label(),
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status?->value,
            'status_label' => $this->status?->label(),
            'severity' => $this->severity,
            'detected_at' => $this->detected_at?->toIso8601String(),
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'follow_ups_count' => $this->whenCounted('follow_ups_count'),
            'lamp' => $this->whenLoaded('lamp', fn (): array => [
                'id' => $this->lamp->id,
                'lamp_code' => $this->lamp->lamp_code,
                'name' => $this->lamp->name,
                'location' => $this->lamp->location,
                'latitude' => $this->lamp->latitude,
                'longitude' => $this->lamp->longitude,
                'power_status' => $this->lamp->power_status,
                'current_ampere' => $this->lamp->current_ampere,
                'power_watt' => $this->lamp->power_watt,
            ]),
            'reporter' => $this->whenLoaded('reporter', fn (): ?array => $this->reporter !== null ? [
                'id' => $this->reporter->id,
                'name' => $this->reporter->name,
            ] : null),
            'assignee' => $this->whenLoaded('assignee', fn (): ?array => $this->assignee !== null ? [
                'id' => $this->assignee->id,
                'name' => $this->assignee->name,
            ] : null),
            'latest_follow_up' => new TicketFollowUpResource($this->whenLoaded('latestFollowUp')),
            'follow_ups' => TicketFollowUpResource::collection($this->whenLoaded('followUps')),
        ];
    }
}
