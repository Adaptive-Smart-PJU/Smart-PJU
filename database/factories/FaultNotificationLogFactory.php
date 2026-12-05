<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Models\FaultNotificationLog;
use App\Models\FaultTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FaultNotificationLog>
 */
class FaultNotificationLogFactory extends Factory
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
            'channel' => NotificationChannel::Telegram,
            'recipient' => '-100'.fake()->numerify('##########'),
            'message' => 'NOTIFIKASI GANGGUAN PJU - '.fake()->sentence(6),
            'status' => NotificationStatus::Sent,
            'response_code' => 200,
            'response_body' => '{"ok":true}',
            'error_message' => null,
            'sent_at' => now(),
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => NotificationStatus::Sent,
            'response_code' => 200,
            'error_message' => null,
            'sent_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => NotificationStatus::Failed,
            'response_code' => 500,
            'response_body' => '{"ok":false}',
            'error_message' => 'Layanan pesan merespons dengan status HTTP 500.',
            'sent_at' => null,
        ]);
    }
}
