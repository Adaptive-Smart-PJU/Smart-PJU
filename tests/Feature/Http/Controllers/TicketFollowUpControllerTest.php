<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketFollowUpControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_teknisi_views_unresolved_fault_ticket_list(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $lamp = Lamp::factory()->create();
        $ticket = FaultTicket::factory()->open()->create([
            'lamp_id' => $lamp->id,
            'assigned_to' => $teknisi->id,
        ]);

        $response = $this->actingAs($teknisi)->get(route('fault-tickets.index'));

        $response->assertOk()
            ->assertSee($ticket->ticket_code)
            ->assertSee($lamp->lamp_code);
    }

    public function test_teknisi_views_fault_ticket_detail_with_follow_up_form(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->open()->create([
            'assigned_to' => $teknisi->id,
        ]);

        $response = $this->actingAs($teknisi)->get(route('fault-tickets.show', $ticket));

        $response->assertOk()
            ->assertSee($ticket->ticket_code)
            ->assertSee('Simpan Catatan Tindak Lanjut');
    }

    public function test_teknisi_stores_follow_up_note_on_fault_ticket(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->open()->create([
            'assigned_to' => $teknisi->id,
        ]);

        $response = $this->actingAs($teknisi)->post(
            route('fault-tickets.follow-ups.store', $ticket),
            [
                'inspection_result' => 'Driver LED terbakar, korosi pada terminal konektor.',
                'repair_action' => 'Mengganti driver LED dan membersihkan terminal.',
                'replaced_components' => 'Driver LED 100W IP67',
                'inspected_at' => now()->subMinutes(30)->format('Y-m-d H:i:s'),
            ],
        );

        $response->assertRedirect(route('fault-tickets.show', $ticket));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('ticket_follow_ups', [
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
            'inspection_result' => 'Driver LED terbakar, korosi pada terminal konektor.',
            'repair_action' => 'Mengganti driver LED dan membersihkan terminal.',
            'replaced_components' => 'Driver LED 100W IP67',
        ]);

        $this->assertDatabaseHas('fault_tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::InProgress->value,
        ]);
    }

    public function test_storing_follow_up_transitions_open_ticket_to_in_progress(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->open()->create([
            'assigned_to' => $teknisi->id,
        ]);

        $this->assertSame(TicketStatus::Open, $ticket->status);

        $this->actingAs($teknisi)->post(
            route('fault-tickets.follow-ups.store', $ticket),
            [
                'inspection_result' => 'Pemeriksaan awal: lampu menyala redup.',
                'inspected_at' => now()->format('Y-m-d H:i:s'),
            ],
        );

        $ticket->refresh();
        $this->assertSame(TicketStatus::InProgress, $ticket->status);
    }

    public function test_pengelola_is_forbidden_from_accessing_fault_ticket_routes(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $ticket = FaultTicket::factory()->open()->create();

        $this->actingAs($pengelola)->get(route('fault-tickets.index'))->assertForbidden();
        $this->actingAs($pengelola)->get(route('fault-tickets.show', $ticket))->assertForbidden();
        $this->actingAs($pengelola)->post(
            route('fault-tickets.follow-ups.store', $ticket),
            [
                'inspection_result' => 'Seharusnya tidak bisa.',
                'inspected_at' => now()->format('Y-m-d H:i:s'),
            ],
        )->assertForbidden();

        $this->assertDatabaseMissing('ticket_follow_ups', [
            'fault_ticket_id' => $ticket->id,
        ]);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $ticket = FaultTicket::factory()->open()->create();

        $this->get(route('fault-tickets.index'))->assertRedirect(route('login'));
        $this->get(route('fault-tickets.show', $ticket))->assertRedirect(route('login'));
    }

    public function test_validation_rejects_missing_required_fields(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->open()->create([
            'assigned_to' => $teknisi->id,
        ]);

        $response = $this->actingAs($teknisi)->post(
            route('fault-tickets.follow-ups.store', $ticket),
            [],
        );

        $response->assertSessionHasErrors(['inspection_result', 'inspected_at']);
        $this->assertDatabaseCount('ticket_follow_ups', 0);
    }

    public function test_validation_rejects_future_inspected_at_date(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->open()->create([
            'assigned_to' => $teknisi->id,
        ]);

        $response = $this->actingAs($teknisi)->post(
            route('fault-tickets.follow-ups.store', $ticket),
            [
                'inspection_result' => 'Pemeriksaan valid.',
                'inspected_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            ],
        );

        $response->assertSessionHasErrors(['inspected_at']);
        $this->assertDatabaseCount('ticket_follow_ups', 0);
    }
}
