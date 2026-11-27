<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TicketStatus;
use Database\Factories\TicketFollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'fault_ticket_id',
    'technician_id',
    'inspection_result',
    'repair_action',
    'replaced_components',
    'status_after',
    'inspected_at',
])]
class TicketFollowUp extends Model
{
    /** @use HasFactory<TicketFollowUpFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status_after' => 'IN_PROGRESS',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_after' => TicketStatus::class,
            'inspected_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FaultTicket, $this>
     */
    public function faultTicket(): BelongsTo
    {
        return $this->belongsTo(FaultTicket::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }
}
