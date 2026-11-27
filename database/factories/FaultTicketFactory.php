<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TicketStatus;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FaultTicket>
 */
class FaultTicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_code' => 'TKT-'.now()->format('Ym').'-'.fake()->unique()->numerify('####'),
            'lamp_id' => Lamp::factory(),
            'reported_by' => User::factory()->pengelola(),
            'assigned_to' => User::factory()->teknisi(),
            'fault_type' => fake()->randomElement(['LAMP_OUTAGE', 'LOW_CURRENT', 'OFFLINE', 'MANUAL_REPORT']),
            'title' => fake()->randomElement([
                'Arus 0.00A terdeteksi saat lampu diperintahkan ON',
                'Perangkat controller tidak mengirim heartbeat > 10 menit',
                'Intensitas pencahayaan tidak merespons mode adaptif',
                'Lampu berkedip tidak stabil akibat fluktuasi tegangan',
            ]),
            'description' => fake()->sentence(12),
            'status' => TicketStatus::Open,
            'severity' => fake()->randomElement(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL']),
            'detected_at' => now()->subHours(fake()->numberBetween(1, 24)),
            'resolved_at' => null,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TicketStatus::Open,
            'resolved_at' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TicketStatus::InProgress,
            'resolved_at' => null,
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TicketStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }
}
