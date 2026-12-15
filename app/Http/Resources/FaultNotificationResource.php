<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\FaultType;
use App\Models\FaultNotificationLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FaultNotificationLog
 */
class FaultNotificationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $ticket = $this->faultTicket;
        $lamp = $ticket?->lamp;
        $faultType = $ticket !== null ? FaultType::tryFrom((string) $ticket->fault_type) : null;
        $occurredAt = $ticket?->detected_at ?? $ticket?->created_at ?? $this->sent_at ?? $this->created_at;

        return [
            'id' => $this->id,
            'fault_ticket_id' => $this->fault_ticket_id,
            'ticket_code' => $ticket?->ticket_code,
            'ticket_status' => $ticket?->status?->value,
            'ticket_status_label' => $ticket?->status?->label(),
            'fault_type' => $ticket?->fault_type,
            'fault_type_label' => $faultType?->label() ?? $ticket?->fault_type,
            'severity' => $ticket?->severity,
            'title' => $ticket?->title,
            'description' => $ticket?->description,
            'message' => $this->message,
            'channel' => $this->channel->value,
            'channel_label' => $this->channel->label(),
            'recipient' => $this->recipient,
            'notification_status' => $this->status->value,
            'notification_status_label' => $this->status->label(),
            'occurred_at' => $occurredAt?->toIso8601String(),
            'sent_at' => $this->sent_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'ticket_url' => $ticket !== null ? route('fault-tickets.show', $ticket) : null,
            'lamp' => $lamp !== null ? [
                'id' => $lamp->id,
                'lamp_code' => $lamp->lamp_code,
                'name' => $lamp->name,
                'location' => $lamp->location,
                'latitude' => $lamp->latitude,
                'longitude' => $lamp->longitude,
                'controller_device_id' => $lamp->controller_device_id,
                'connectivity_status' => $lamp->connectivity_status,
            ] : null,
        ];
    }
}
