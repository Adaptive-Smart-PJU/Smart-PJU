<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Enums\FaultType;
use App\Enums\TicketStatus;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\TicketFollowUp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaultTicketViewingTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_views_all_tickets_including_resolved_with_summary_and_follow_up_progress(): void
    {
        $teknisi = User::factory()->teknisi()->create(['name' => 'Teknisi Budi']);
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-53-01',
            'location' => 'Jl. Telekomunikasi No. 1',
        ]);

        $openTicket = FaultTicket::factory()->open()->create([
            'ticket_code' => 'TKT-202612-0011',
            'lamp_id' => $lamp->id,
            'severity' => 'HIGH',
        ]);
        $inProgressTicket = FaultTicket::factory()->inProgress()->create([
            'ticket_code' => 'TKT-202612-0012',
            'lamp_id' => $lamp->id,
            'severity' => 'MEDIUM',
        ]);
        $resolvedTicket = FaultTicket::factory()->resolved()->create([
            'ticket_code' => 'TKT-202612-0013',
            'lamp_id' => $lamp->id,
            'severity' => 'LOW',
            'resolved_at' => now()->subHour(),
        ]);

        TicketFollowUp::factory()->resolved()->create([
            'fault_ticket_id' => $resolvedTicket->id,
            'technician_id' => $teknisi->id,
            'inspection_result' => 'Modul LED dan sekring sudah diganti.',
            'inspected_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($teknisi)->get(route('fault-tickets.index'));

        $response->assertOk()
            ->assertSee($openTicket->ticket_code)
            ->assertSee($inProgressTicket->ticket_code)
            ->assertSee($resolvedTicket->ticket_code)
            ->assertSee('1 catatan')
            ->assertSee('Modul LED dan sekring sudah diganti.')
            ->assertSee('Teknisi Budi');
    }

    public function test_teknisi_filters_fault_tickets_by_status_severity_fault_type_and_search(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $lampA = Lamp::factory()->create([
            'lamp_code' => 'PJU-ALPHA-01',
            'location' => 'Gerbang Utama',
        ]);
        $lampB = Lamp::factory()->create([
            'lamp_code' => 'PJU-BETA-02',
            'location' => 'Area Danau',
        ]);

        FaultTicket::factory()->open()->create([
            'ticket_code' => 'TKT-202612-0101',
            'lamp_id' => $lampA->id,
            'severity' => 'CRITICAL',
            'fault_type' => FaultType::LampOutage->value,
        ]);
        FaultTicket::factory()->resolved()->create([
            'ticket_code' => 'TKT-202612-0102',
            'lamp_id' => $lampB->id,
            'severity' => 'LOW',
            'fault_type' => FaultType::LowCurrent->value,
        ]);

        $this->actingAs($teknisi)->get(route('fault-tickets.index', [
            'status' => TicketStatus::Resolved->value,
            'severity' => 'LOW',
            'fault_type' => FaultType::LowCurrent->value,
            'search' => 'Area Danau',
        ]))
            ->assertOk()
            ->assertSee('TKT-202612-0102')
            ->assertDontSee('TKT-202612-0101');
    }

    public function test_invalid_filter_parameters_return_validation_errors(): void
    {
        $teknisi = User::factory()->teknisi()->create();

        $this->actingAs($teknisi)->get(route('fault-tickets.index', [
            'status' => 'INVALID_STATUS',
            'severity' => 'EXTREME',
            'fault_type' => 'UNKNOWN_FAULT',
        ]))->assertSessionHasErrors(['status', 'severity', 'fault_type']);
    }

    public function test_teknisi_views_full_handling_notes_and_ticket_details_for_resolved_ticket(): void
    {
        $teknisi = User::factory()->teknisi()->create(['name' => 'Teknisi Andi']);
        $pengelola = User::factory()->pengelola()->create(['name' => 'Pengelola Rina']);
        $lamp = Lamp::factory()->create([
            'lamp_code' => 'PJU-DET-53',
            'location' => 'Koridor Gedung Kuliah Umum',
        ]);

        $ticket = FaultTicket::factory()->resolved()->create([
            'ticket_code' => 'TKT-202612-0201',
            'lamp_id' => $lamp->id,
            'reported_by' => $pengelola->id,
            'assigned_to' => $teknisi->id,
            'fault_type' => FaultType::LampOutage->value,
            'resolved_at' => '2026-12-06 10:30:00',
        ]);

        TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
            'inspection_result' => 'Sekring 10A putus dan soket terbakar.',
            'repair_action' => 'Mengganti sekring dan merapikan konektor.',
            'replaced_components' => 'Fuse 10A, Soket IP67',
            'status_after' => TicketStatus::Resolved,
            'inspected_at' => '2026-12-06 10:25:00',
        ]);

        $response = $this->actingAs($teknisi)->get(route('fault-tickets.show', $ticket));

        $response->assertOk()
            ->assertSee('TKT-202612-0201')
            ->assertSee(FaultType::LampOutage->label())
            ->assertSee('Teknisi Andi')
            ->assertSee('Pengelola Rina')
            ->assertSee('06/12/2026 10:30:00')
            ->assertSee('Sekring 10A putus dan soket terbakar.')
            ->assertSee('Mengganti sekring dan merapikan konektor.')
            ->assertSee('Fuse 10A, Soket IP67')
            ->assertSee('Resolved');
    }

    public function test_teknisi_gets_json_fault_ticket_list_and_detail_with_handling_notes(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $lamp = Lamp::factory()->create(['lamp_code' => 'PJU-JSON-53']);
        $ticket = FaultTicket::factory()->inProgress()->create([
            'ticket_code' => 'TKT-202612-0301',
            'lamp_id' => $lamp->id,
            'assigned_to' => $teknisi->id,
        ]);
        TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
            'inspection_result' => 'Kabel fasa longgar pada terminal tiang.',
            'status_after' => TicketStatus::InProgress,
        ]);

        $listResponse = $this->actingAs($teknisi)->getJson(route('fault-tickets.index'));
        $listResponse->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.in_progress', 1)
            ->assertJsonPath('data.0.ticket_code', 'TKT-202612-0301')
            ->assertJsonPath('data.0.follow_ups_count', 1)
            ->assertJsonPath('data.0.latest_follow_up.inspection_result', 'Kabel fasa longgar pada terminal tiang.');

        $detailResponse = $this->actingAs($teknisi)->getJson(route('fault-tickets.show', $ticket));
        $detailResponse->assertOk()
            ->assertJsonPath('data.ticket_code', 'TKT-202612-0301')
            ->assertJsonPath('data.follow_ups_count', 1)
            ->assertJsonPath('data.follow_ups.0.inspection_result', 'Kabel fasa longgar pada terminal tiang.');
    }

    public function test_access_control_restricts_fault_ticket_endpoints_to_teknisi(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $ticket = FaultTicket::factory()->open()->create();

        $this->actingAs($pengelola)->get(route('fault-tickets.index'))->assertForbidden();
        $this->actingAs($pengelola)->get(route('fault-tickets.show', $ticket))->assertForbidden();

        auth()->logout();

        $this->get(route('fault-tickets.index'))->assertRedirect(route('login'));
        $this->get(route('fault-tickets.show', $ticket))->assertRedirect(route('login'));
    }
}
