<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Enums\FaultType;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\TicketStatus;
use App\Models\FaultNotificationLog;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaultNotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_views_incoming_fault_notifications_page(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-NOTIF-01',
            'location' => 'Jl. Telekomunikasi Gerbang Selatan',
        ]);
        $ticket = FaultTicket::factory()->open()->create([
            'ticket_code' => 'TKT-202612-0101',
            'lamp_id' => $lamp->id,
            'fault_type' => FaultType::LampOutage->value,
            'severity' => 'CRITICAL',
            'title' => 'Lampu padam total saat perintah ON',
            'detected_at' => '2026-12-05 21:15:00',
        ]);
        FaultNotificationLog::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'channel' => NotificationChannel::Telegram,
            'status' => NotificationStatus::Sent,
            'sent_at' => '2026-12-05 21:15:05',
        ]);

        $response = $this->actingAs($teknisi)->get(route('fault-notifications.index'));

        $response->assertOk()
            ->assertSee('Daftar Notifikasi Gangguan Masuk')
            ->assertSee('PJU-NOTIF-01')
            ->assertSee('Jl. Telekomunikasi Gerbang Selatan')
            ->assertSee('TKT-202612-0101')
            ->assertSee('CRITICAL')
            ->assertSee(FaultType::LampOutage->label());
    }

    public function test_teknisi_gets_prioritized_fault_notifications_from_json_endpoint(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $lowTicket = FaultTicket::factory()->open()->create([
            'ticket_code' => 'TKT-202612-0001',
            'severity' => 'LOW',
            'detected_at' => '2026-12-05 22:00:00',
        ]);
        $resolvedCriticalTicket = FaultTicket::factory()->resolved()->create([
            'ticket_code' => 'TKT-202612-0002',
            'severity' => 'CRITICAL',
            'detected_at' => '2026-12-05 23:00:00',
        ]);
        $highTicket = FaultTicket::factory()->open()->create([
            'ticket_code' => 'TKT-202612-0003',
            'severity' => 'HIGH',
            'detected_at' => '2026-12-05 20:00:00',
        ]);
        $criticalOpenTicket = FaultTicket::factory()->inProgress()->create([
            'ticket_code' => 'TKT-202612-0004',
            'severity' => 'CRITICAL',
            'detected_at' => '2026-12-05 19:00:00',
        ]);

        FaultNotificationLog::factory()->create(['fault_ticket_id' => $lowTicket->id]);
        FaultNotificationLog::factory()->create(['fault_ticket_id' => $resolvedCriticalTicket->id]);
        FaultNotificationLog::factory()->create(['fault_ticket_id' => $highTicket->id]);
        FaultNotificationLog::factory()->create(['fault_ticket_id' => $criticalOpenTicket->id]);

        $response = $this->actingAs($teknisi)->getJson(route('fault-notifications.index'));

        $response->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.ticket_code', 'TKT-202612-0004')
            ->assertJsonPath('data.1.ticket_code', 'TKT-202612-0003')
            ->assertJsonPath('data.2.ticket_code', 'TKT-202612-0001')
            ->assertJsonPath('data.3.ticket_code', 'TKT-202612-0002')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.unresolved', 3)
            ->assertJsonPath('meta.critical_high', 2)
            ->assertJsonPath('meta.open', 2)
            ->assertJsonPath('meta.in_progress', 1);

        $dataEndpointResponse = $this->actingAs($teknisi)->getJson(route('fault-notifications.data'));

        $dataEndpointResponse->assertOk()
            ->assertJsonPath('data.0.ticket_code', 'TKT-202612-0004');
    }

    public function test_teknisi_filters_fault_notifications_by_search_severity_type_and_status(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $matchingLamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-FILTER-01',
            'location' => 'Jl. Bojongsoang Raya',
        ]);
        $matchingTicket = FaultTicket::factory()->open()->create([
            'lamp_id' => $matchingLamp->id,
            'fault_type' => FaultType::Offline->value,
            'severity' => 'CRITICAL',
        ]);
        FaultNotificationLog::factory()->create(['fault_ticket_id' => $matchingTicket->id]);

        $otherLamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-OTHER-99',
            'location' => 'Jl. Sukabirus',
        ]);
        $otherTicket = FaultTicket::factory()->resolved()->create([
            'lamp_id' => $otherLamp->id,
            'fault_type' => FaultType::LowCurrent->value,
            'severity' => 'LOW',
        ]);
        FaultNotificationLog::factory()->create(['fault_ticket_id' => $otherTicket->id]);

        $response = $this->actingAs($teknisi)->getJson(route('fault-notifications.data', [
            'search' => 'Bojongsoang',
            'severity' => 'CRITICAL',
            'fault_type' => FaultType::Offline->value,
            'ticket_status' => TicketStatus::Open->value,
        ]));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.lamp.lamp_code', 'PJU-FILTER-01')
            ->assertJsonPath('data.0.fault_type', FaultType::Offline->value)
            ->assertJsonPath('data.0.severity', 'CRITICAL');
    }

    public function test_dashboard_shows_incoming_fault_notifications_panel_only_to_teknisi(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $pengelola = User::factory()->pengelola()->create();
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-DASH-01',
            'location' => 'Area Gerbang Timur',
        ]);
        $ticket = FaultTicket::factory()->open()->create([
            'lamp_id' => $lamp->id,
            'severity' => 'HIGH',
        ]);
        FaultNotificationLog::factory()->create(['fault_ticket_id' => $ticket->id]);

        $teknisiResponse = $this->actingAs($teknisi)->get(route('dashboard'));
        $teknisiResponse->assertOk()
            ->assertSee('Notifikasi Gangguan Masuk')
            ->assertSee('PJU-DASH-01')
            ->assertSee('Area Gerbang Timur');

        $pengelolaResponse = $this->actingAs($pengelola)->get(route('dashboard'));
        $pengelolaResponse->assertOk()
            ->assertDontSee('panel-technician-notifications');
    }

    public function test_pengelola_is_forbidden_from_accessing_technician_fault_notifications(): void
    {
        $pengelola = User::factory()->pengelola()->create();

        $this->actingAs($pengelola)->get(route('fault-notifications.index'))->assertForbidden();
        $this->actingAs($pengelola)->getJson(route('fault-notifications.data'))->assertForbidden();
    }

    public function test_unauthenticated_user_cannot_access_fault_notifications(): void
    {
        $this->get(route('fault-notifications.index'))->assertRedirect(route('login'));
        $this->getJson(route('fault-notifications.data'))->assertUnauthorized();
    }

    public function test_invalid_filter_parameters_are_rejected(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $response = $this->actingAs($teknisi)->getJson(route('fault-notifications.data', [
            'severity' => 'INVALID_LEVEL',
        ]));

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['severity']);
    }

    public function test_renders_empty_state_when_no_fault_notifications_exist(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $response = $this->actingAs($teknisi)->get(route('fault-notifications.index'));

        $response->assertOk()
            ->assertSee('Tidak ada notifikasi gangguan yang sesuai dengan filter.');
    }
}
