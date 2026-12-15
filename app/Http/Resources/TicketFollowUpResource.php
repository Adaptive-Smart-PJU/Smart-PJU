<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\TicketFollowUp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin TicketFollowUp
 */
class TicketFollowUpResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fault_ticket_id' => $this->fault_ticket_id,
            'inspection_result' => $this->inspection_result,
            'repair_action' => $this->repair_action,
            'replaced_components' => $this->replaced_components,
            'status_after' => $this->status_after?->value,
            'status_after_label' => $this->status_after?->label(),
            'inspected_at' => $this->inspected_at?->toIso8601String(),
            'technician' => $this->whenLoaded('technician', fn (): array => [
                'id' => $this->technician->id,
                'name' => $this->technician->name,
                'email' => $this->technician->email,
            ]),
        ];
    }
}
