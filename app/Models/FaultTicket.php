<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TicketStatus;
use Database\Factories\FaultTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'ticket_code',
    'lamp_id',
    'reported_by',
    'assigned_to',
    'fault_type',
    'title',
    'description',
    'status',
    'severity',
    'detected_at',
    'resolved_at',
])]
class FaultTicket extends Model
{
    /** @use HasFactory<FaultTicketFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'fault_type' => 'LAMP_FAULT',
        'status' => 'OPEN',
        'severity' => 'MEDIUM',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lamp, $this>
     */
    public function lamp(): BelongsTo
    {
        return $this->belongsTo(Lamp::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<TicketFollowUp, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(TicketFollowUp::class)->orderByDesc('inspected_at');
    }

    /**
     * @return HasOne<TicketFollowUp, $this>
     */
    public function latestFollowUp(): HasOne
    {
        return $this->hasOne(TicketFollowUp::class)->latestOfMany('inspected_at');
    }

    #[Scope]
    protected function open(Builder $query): Builder
    {
        return $query->where('status', TicketStatus::Open);
    }

    #[Scope]
    protected function unresolved(Builder $query): Builder
    {
        return $query->whereIn('status', [TicketStatus::Open, TicketStatus::InProgress]);
    }
}
