<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'pengelola',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function isPengelola(): bool
    {
        return $this->role === UserRole::Pengelola;
    }

    public function isTeknisi(): bool
    {
        return $this->role === UserRole::Teknisi;
    }

    /**
     * @return HasMany<FaultTicket, $this>
     */
    public function reportedFaultTickets(): HasMany
    {
        return $this->hasMany(FaultTicket::class, 'reported_by');
    }

    /**
     * @return HasMany<FaultTicket, $this>
     */
    public function assignedFaultTickets(): HasMany
    {
        return $this->hasMany(FaultTicket::class, 'assigned_to');
    }

    /**
     * @return HasMany<TicketFollowUp, $this>
     */
    public function ticketFollowUps(): HasMany
    {
        return $this->hasMany(TicketFollowUp::class, 'technician_id');
    }

    /**
     * @return HasMany<ConfigurationHistory, $this>
     */
    public function configurationHistories(): HasMany
    {
        return $this->hasMany(ConfigurationHistory::class, 'changed_by');
    }
}
