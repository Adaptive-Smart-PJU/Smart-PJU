<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\FaultNotificationLog;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\TicketFollowUp;
use App\Models\User;
use App\Services\FaultNotificationService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FaultTicketSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $notificationService = app(FaultNotificationService::class);
        $pengelola = User::query()->where('role', UserRole::Pengelola)->first()
            ?? User::factory()->pengelola()->create();

        $teknisi = User::query()->where('role', UserRole::Teknisi)->first()
            ?? User::factory()->teknisi()->create();

        $lamps = Lamp::query()->orderBy('id')->take(4)->get();

        if ($lamps->count() < 4) {
            $missing = 4 - $lamps->count();
            $lamps = $lamps->concat(Lamp::factory()->count($missing)->create());
        }

        $ticketDefinitions = [
            [
                'ticket_code' => 'TKT-202611-0001',
                'lamp_id' => $lamps[0]->id,
                'reported_by' => null,
                'assigned_to' => $teknisi->id,
                'fault_type' => 'LAMP_OUTAGE',
                'title' => 'Indikasi lampu putus: arus 0.000A saat perintah ON',
                'description' => 'Sistem mendeteksi pembacaan arus di bawah ambang batas normal (0.000 A) meskipun relay controller berstatus ON.',
                'status' => TicketStatus::Open,
                'severity' => 'HIGH',
                'detected_at' => now()->subHours(5),
                'resolved_at' => null,
            ],
            [
                'ticket_code' => 'TKT-202611-0002',
                'lamp_id' => $lamps[1]->id,
                'reported_by' => null,
                'assigned_to' => $teknisi->id,
                'fault_type' => 'OFFLINE',
                'title' => 'Controller node tidak mengirim telemetri (Offline > 10 menit)',
                'description' => 'Heartbeat timeout terdeteksi oleh scheduler. Node mesh tidak merespons paket polling dari gateway.',
                'status' => TicketStatus::Open,
                'severity' => 'CRITICAL',
                'detected_at' => now()->subHours(3),
                'resolved_at' => null,
            ],
            [
                'ticket_code' => 'TKT-202611-0003',
                'lamp_id' => $lamps[2]->id,
                'reported_by' => $pengelola->id,
                'assigned_to' => null,
                'fault_type' => 'LOW_CURRENT',
                'title' => 'Penurunan arus tidak wajar dan lampu redup terus-menerus',
                'description' => 'Sensor PIR mendeteksi aktivitas kendaraan, namun intensitas PWM tertahan pada 30% dan arus terukur 0.04A.',
                'status' => TicketStatus::Open,
                'severity' => 'MEDIUM',
                'detected_at' => now()->subHours(1),
                'resolved_at' => null,
            ],
            [
                'ticket_code' => 'TKT-202611-0004',
                'lamp_id' => $lamps[3]->id,
                'reported_by' => $pengelola->id,
                'assigned_to' => $teknisi->id,
                'fault_type' => 'MANUAL_REPORT',
                'title' => 'Kaca pelindung luminer retak dan kemasukan air hujan',
                'description' => 'Laporan visual patroli malam menunjukkan kondensasi di dalam rumah lampu.',
                'status' => TicketStatus::InProgress,
                'severity' => 'MEDIUM',
                'detected_at' => now()->subDays(1),
                'resolved_at' => null,
            ],
        ];

        foreach ($ticketDefinitions as $definition) {
            $ticket = FaultTicket::updateOrCreate(
                ['ticket_code' => $definition['ticket_code']],
                $definition,
            );

            $ticket->loadMissing('lamp');

            FaultNotificationLog::firstOrCreate(
                ['fault_ticket_id' => $ticket->id],
                [
                    'channel' => NotificationChannel::Telegram,
                    'recipient' => 'Grup Teknisi Lapangan PJU',
                    'message' => $notificationService->buildMessage($ticket),
                    'status' => NotificationStatus::Sent,
                    'response_code' => 200,
                    'response_body' => '{"ok":true}',
                    'error_message' => null,
                    'sent_at' => $ticket->detected_at ?? now(),
                ],
            );

            if ($ticket->status === TicketStatus::InProgress) {
                TicketFollowUp::firstOrCreate(
                    [
                        'fault_ticket_id' => $ticket->id,
                        'technician_id' => $teknisi->id,
                        'status_after' => TicketStatus::InProgress,
                    ],
                    [
                        'inspection_result' => 'Pemeriksaan fisik tiang selesai: gasket penutup luminer getas sehingga air merembes ke kompartemen driver.',
                        'repair_action' => 'Mengeringkan kompartemen driver dan mengukur isolasi kabel; menunggu pemasangan gasket silikon baru.',
                        'replaced_components' => null,
                        'inspected_at' => now()->subHours(12),
                    ],
                );
            }
        }
    }
}
