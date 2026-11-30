<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\FaultTicket;
use App\Models\TicketFollowUp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketFollowUp>
 */
class TicketFollowUpFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fault_ticket_id' => FaultTicket::factory(),
            'technician_id' => User::factory()->teknisi(),
            'inspection_result' => 'Pemeriksaan tegangan terminal 220V normal, ditemukan modul driver LED terbakar.',
            'repair_action' => 'Melepas driver LED lama, membersihkan soket konektor, dan memasang unit pengganti.',
            'replaced_components' => 'Driver LED 100W IP67',
            'status_after' => TicketStatus::InProgress,
            'inspected_at' => now(),
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_after' => TicketStatus::Resolved,
        ]);
    }
}
