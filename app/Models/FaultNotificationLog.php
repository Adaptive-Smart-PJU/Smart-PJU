<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use Database\Factories\FaultNotificationLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'fault_ticket_id',
    'channel',
    'recipient',
    'message',
    'status',
    'response_code',
    'response_body',
    'error_message',
    'sent_at',
])]
class FaultNotificationLog extends Model
{
    /** @use HasFactory<FaultNotificationLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'status' => NotificationStatus::class,
            'response_code' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FaultTicket, $this>
     */
    public function faultTicket(): BelongsTo
    {
        return $this->belongsTo(FaultTicket::class);
    }

    public function wasSent(): bool
    {
        return $this->status === NotificationStatus::Sent;
    }
}
