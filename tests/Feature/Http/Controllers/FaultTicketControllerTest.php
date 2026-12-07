<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Models\FaultNotificationLog;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FaultTicketControllerTest extends TestCase
{
    use RefreshDatabase;

    private const BOT_TOKEN = '123456:TEST-BOT-TOKEN';

    private const CHAT_ID = '-1001234567890';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'services.fault_notification.channel' => 'telegram',
            'services.fault_notification.timezone' => 'Asia/Jakarta',
            'services.fault_notification.telegram.bot_token' => self::BOT_TOKEN,
            'services.fault_notification.telegram.chat_id' => self::CHAT_ID,
        ]);
    }

    public function test_pengelola_records_fault_and_notifies_technician_group(): void
    {
        $this->travelTo('2026-12-05 14:00:00');
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 77]])]);

        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-777',
            'location' => 'Jl. Telekomunikasi No. 1, Bandung',
        ]);

        $response = $this->actingAs($pengelola)->post(route('lamps.fault-tickets.store', $lamp), [
            'fault_type' => 'LAMP_OUTAGE',
            'severity' => 'HIGH',
            'title' => 'Arus 0.00A terdeteksi saat lampu diperintahkan ON',
            'description' => 'Laporan warga, lampu padam sejak pukul 19.00.',
            'detected_at' => '2026-12-05 13:00:00',
        ]);

        $faultTicket = FaultTicket::sole();

        $response->assertRedirect(route('lamps.show', $lamp));
        $response->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'Notifikasi terkirim'));

        $this->assertSame('TKT-202612-0001', $faultTicket->ticket_code);
        $this->assertSame($lamp->id, $faultTicket->lamp_id);
        $this->assertSame($pengelola->id, $faultTicket->reported_by);
        $this->assertSame(TicketStatus::Open, $faultTicket->status);
        $this->assertSame('LAMP_OUTAGE', $faultTicket->fault_type);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.telegram.org/bot'.self::BOT_TOKEN.'/sendMessage'
                && $request['chat_id'] === self::CHAT_ID
                && str_contains($request['text'], 'PJU-777')
                && str_contains($request['text'], 'Jl. Telekomunikasi No. 1, Bandung')
                && str_contains($request['text'], '05/12/2026 20:00:00 WIB')
                && str_contains($request['text'], 'Lampu Padam / Putus (LAMP_OUTAGE)');
        });

        $this->assertDatabaseHas('fault_notification_logs', [
            'fault_ticket_id' => $faultTicket->id,
            'channel' => NotificationChannel::Telegram->value,
            'recipient' => self::CHAT_ID,
            'status' => NotificationStatus::Sent->value,
            'response_code' => 200,
            'error_message' => null,
        ]);
    }

    public function test_fault_is_still_recorded_when_messaging_service_rejects_delivery(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)]);

        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();

        $response = $this->actingAs($pengelola)->post(route('lamps.fault-tickets.store', $lamp), [
            'fault_type' => 'LOW_CURRENT',
            'severity' => 'MEDIUM',
            'title' => 'Arus di bawah ambang normal',
        ]);

        $response->assertRedirect(route('lamps.show', $lamp));
        $response->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'gagal dikirim'));

        $notificationLog = FaultNotificationLog::sole();

        $this->assertSame(FaultTicket::sole()->id, $notificationLog->fault_ticket_id);
        $this->assertSame(NotificationStatus::Failed, $notificationLog->status);
        $this->assertSame(400, $notificationLog->response_code);
        $this->assertStringContainsString('chat not found', (string) $notificationLog->response_body);
        $this->assertNull($notificationLog->sent_at);
    }

    public function test_connection_failure_is_logged_without_leaking_bot_token(): void
    {
        Http::fake(['api.telegram.org/*' => Http::failedConnection('cURL error 6: Could not resolve host for https://api.telegram.org/bot'.self::BOT_TOKEN.'/sendMessage')]);

        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();

        $this->actingAs($pengelola)->post(route('lamps.fault-tickets.store', $lamp), [
            'fault_type' => 'OFFLINE',
            'severity' => 'CRITICAL',
            'title' => 'Perangkat tidak mengirim heartbeat',
        ])->assertRedirect(route('lamps.show', $lamp));

        $notificationLog = FaultNotificationLog::sole();

        $this->assertSame(NotificationStatus::Failed, $notificationLog->status);
        $this->assertStringContainsString('Gagal terhubung', (string) $notificationLog->error_message);
        $this->assertStringNotContainsString(self::BOT_TOKEN, (string) $notificationLog->error_message);
    }

    public function test_ticket_code_continues_sequence_within_the_same_month(): void
    {
        $this->travelTo('2026-12-05 14:00:00');
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        FaultTicket::factory()->create(['ticket_code' => 'TKT-202612-0009']);
        FaultTicket::factory()->create(['ticket_code' => 'TKT-202611-0042']);

        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();

        $this->actingAs($pengelola)->post(route('lamps.fault-tickets.store', $lamp), [
            'fault_type' => 'LAMP_FAULT',
            'severity' => 'LOW',
            'title' => 'Lampu berkedip',
        ]);

        $this->assertDatabaseHas('fault_tickets', [
            'lamp_id' => $lamp->id,
            'ticket_code' => 'TKT-202612-0010',
        ]);
    }

    public function test_teknisi_is_forbidden_from_recording_fault(): void
    {
        Http::fake();

        $teknisi = User::factory()->teknisi()->create();
        $lamp = Lamp::factory()->create();

        $this->actingAs($teknisi)->post(route('lamps.fault-tickets.store', $lamp), [
            'fault_type' => 'LAMP_OUTAGE',
            'severity' => 'HIGH',
            'title' => 'Seharusnya tidak bisa.',
        ])->assertForbidden();

        $this->assertDatabaseCount('fault_tickets', 0);
        Http::assertNothingSent();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $lamp = Lamp::factory()->create();

        $this->post(route('lamps.fault-tickets.store', $lamp), [
            'fault_type' => 'LAMP_OUTAGE',
            'severity' => 'HIGH',
            'title' => 'Tanpa login.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('fault_tickets', 0);
    }

    public function test_validation_rejects_invalid_fault_input(): void
    {
        Http::fake();

        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();

        $this->actingAs($pengelola)->post(route('lamps.fault-tickets.store', $lamp), [
            'fault_type' => 'UNKNOWN_TYPE',
            'severity' => 'URGENT',
            'title' => '',
            'detected_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertSessionHasErrors(['fault_type', 'severity', 'title', 'detected_at']);

        $this->assertDatabaseCount('fault_tickets', 0);
        Http::assertNothingSent();
    }

    public function test_lamp_detail_shows_notification_delivery_log(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create();
        $faultTicket = FaultTicket::factory()->create(['lamp_id' => $lamp->id]);
        FaultNotificationLog::factory()->failed()->create([
            'fault_ticket_id' => $faultTicket->id,
            'error_message' => 'Layanan Telegram menolak pengiriman (HTTP 500).',
        ]);

        $this->actingAs($pengelola)->get(route('lamps.show', $lamp))
            ->assertOk()
            ->assertSee('Catat Gangguan &amp; Kirim Notifikasi ke Teknisi', false)
            ->assertSee($faultTicket->ticket_code)
            ->assertSee('Layanan Telegram menolak pengiriman (HTTP 500).');
    }

    public function test_teknisi_does_not_see_fault_report_form_on_lamp_detail(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $lamp = Lamp::factory()->create();

        $this->actingAs($teknisi)->get(route('lamps.show', $lamp))
            ->assertOk()
            ->assertDontSee('btn-submit-fault-ticket');
    }
}
