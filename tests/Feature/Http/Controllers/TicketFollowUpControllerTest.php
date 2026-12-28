<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\TicketFollowUp;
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

    public function test_teknisi_deletes_own_follow_up_note_and_reverts_ticket_to_open_when_last_note_removed(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
        ]);

        $response = $this->actingAs($teknisi)->delete(
            route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]),
        );

        $response->assertRedirect(route('fault-tickets.show', $ticket));
        $response->assertSessionHas('status', 'Catatan tindak lanjut berhasil dihapus.');

        $this->assertDatabaseMissing('ticket_follow_ups', [
            'id' => $followUp->id,
        ]);
        $this->assertDatabaseHas('fault_tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::Open->value,
        ]);
    }

    public function test_deleting_one_of_multiple_follow_ups_keeps_ticket_in_progress(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $firstFollowUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
        ]);
        $secondFollowUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)->delete(
            route('fault-tickets.follow-ups.destroy', [$ticket, $firstFollowUp]),
        )->assertRedirect(route('fault-tickets.show', $ticket));

        $this->assertDatabaseMissing('ticket_follow_ups', ['id' => $firstFollowUp->id]);
        $this->assertDatabaseHas('ticket_follow_ups', ['id' => $secondFollowUp->id]);
        $this->assertDatabaseHas('fault_tickets', [
            'id' => $ticket->id,
            'status' => TicketStatus::InProgress->value,
        ]);
    }

    public function test_teknisi_deletes_own_follow_up_via_json_request(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
        ]);

        $response = $this->actingAs($teknisi)->deleteJson(
            route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]),
        );

        $response->assertOk()
            ->assertJson([
                'message' => 'Catatan tindak lanjut berhasil dihapus.',
                'ticket_status' => TicketStatus::Open->value,
            ]);

        $this->assertDatabaseMissing('ticket_follow_ups', [
            'id' => $followUp->id,
        ]);
    }

    public function test_teknisi_cannot_delete_another_technicians_follow_up_note(): void
    {
        $authorTeknisi = User::factory()->teknisi()->create();
        $otherTeknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create();
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $authorTeknisi->id,
        ]);

        $this->actingAs($otherTeknisi)->delete(
            route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]),
        )->assertForbidden();

        $this->assertDatabaseHas('ticket_follow_ups', [
            'id' => $followUp->id,
        ]);
    }

    public function test_teknisi_cannot_delete_follow_up_on_resolved_ticket(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->resolved()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $followUp = TicketFollowUp::factory()->resolved()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)->delete(
            route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]),
        )->assertRedirect(route('fault-tickets.show', $ticket))
            ->assertSessionHasErrors(['follow_up']);

        $this->actingAs($teknisi)->deleteJson(
            route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]),
        )->assertStatus(422);

        $this->assertDatabaseHas('ticket_follow_ups', [
            'id' => $followUp->id,
        ]);
    }

    public function test_deleting_follow_up_from_mismatched_ticket_returns_not_found(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticketA = FaultTicket::factory()->inProgress()->create();
        $ticketB = FaultTicket::factory()->inProgress()->create();
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticketA->id,
            'technician_id' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)->delete(
            route('fault-tickets.follow-ups.destroy', [$ticketB, $followUp]),
        )->assertNotFound();

        $this->assertDatabaseHas('ticket_follow_ups', [
            'id' => $followUp->id,
        ]);
    }

    public function test_pengelola_is_forbidden_from_deleting_follow_up_note(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $ticket = FaultTicket::factory()->inProgress()->create();
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
        ]);

        $this->actingAs($pengelola)->delete(
            route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]),
        )->assertForbidden();

        $this->assertDatabaseHas('ticket_follow_ups', [
            'id' => $followUp->id,
        ]);
    }

    public function test_unauthenticated_user_cannot_delete_follow_up_note(): void
    {
        $ticket = FaultTicket::factory()->inProgress()->create();
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
        ]);

        $this->delete(
            route('fault-tickets.follow-ups.destroy', [$ticket, $followUp]),
        )->assertRedirect(route('login'));

        $this->assertDatabaseHas('ticket_follow_ups', [
            'id' => $followUp->id,
        ]);
    }

    public function test_show_page_displays_delete_button_with_confirmation_only_for_deletable_follow_ups(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $otherTeknisi = User::factory()->teknisi()->create();

        $inProgressTicket = FaultTicket::factory()->inProgress()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $ownFollowUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $inProgressTicket->id,
            'technician_id' => $teknisi->id,
        ]);
        $otherFollowUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $inProgressTicket->id,
            'technician_id' => $otherTeknisi->id,
        ]);

        $this->actingAs($teknisi)->get(route('fault-tickets.show', $inProgressTicket))
            ->assertOk()
            ->assertSee('btn-delete-follow-up-'.$ownFollowUp->id)
            ->assertSee('btn-delete-follow-up-mobile-'.$ownFollowUp->id)
            ->assertSee('return confirm(', false)
            ->assertDontSee('btn-delete-follow-up-'.$otherFollowUp->id)
            ->assertDontSee('btn-delete-follow-up-mobile-'.$otherFollowUp->id);

        $resolvedTicket = FaultTicket::factory()->resolved()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $resolvedFollowUp = TicketFollowUp::factory()->resolved()->create([
            'fault_ticket_id' => $resolvedTicket->id,
            'technician_id' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)->get(route('fault-tickets.show', $resolvedTicket))
            ->assertOk()
            ->assertDontSee('btn-delete-follow-up-'.$resolvedFollowUp->id)
            ->assertDontSee('btn-delete-follow-up-mobile-'.$resolvedFollowUp->id);
    }

    public function test_teknisi_resolves_fault_ticket_with_optional_resolution_note(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create([
            'assigned_to' => null,
            'resolved_at' => null,
        ]);

        $response = $this->actingAs($teknisi)->patch(
            route('fault-tickets.status.update', $ticket),
            [
                'status' => TicketStatus::Resolved->value,
                'resolution_note' => 'Lampu sudah menyala normal 0.45 A setelah penggantian driver.',
            ],
        );

        $response->assertRedirect(route('fault-tickets.show', $ticket))
            ->assertSessionHas('status');

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertSame($teknisi->id, $ticket->assigned_to);

        $this->assertDatabaseHas('ticket_follow_ups', [
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
            'inspection_result' => 'Lampu sudah menyala normal 0.45 A setelah penggantian driver.',
            'status_after' => TicketStatus::Resolved->value,
        ]);
    }

    public function test_teknisi_reopens_resolved_fault_ticket_to_in_progress(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->resolved()->create([
            'assigned_to' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)->patch(
            route('fault-tickets.status.update', $ticket),
            ['status' => TicketStatus::InProgress->value],
        )->assertRedirect(route('fault-tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertNull($ticket->resolved_at);
    }

    public function test_teknisi_updates_own_follow_up_note_and_can_mark_ticket_resolved(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
            'inspection_result' => 'Catatan awal.',
        ]);

        $response = $this->actingAs($teknisi)->put(
            route('fault-tickets.follow-ups.update', [$ticket, $followUp]),
            [
                'inspection_result' => 'Driver LED diganti dan diuji normal.',
                'repair_action' => 'Ganti driver LED 50W',
                'replaced_components' => 'Driver LED 50W',
                'inspected_at' => now()->subMinutes(5)->format('Y-m-d H:i:s'),
                'status_after' => TicketStatus::Resolved->value,
            ],
        );

        $response->assertRedirect(route('fault-tickets.show', $ticket))
            ->assertSessionHas('status', 'Catatan tindak lanjut berhasil diperbarui.');

        $followUp->refresh();
        $this->assertSame('Driver LED diganti dan diuji normal.', $followUp->inspection_result);
        $this->assertSame('Ganti driver LED 50W', $followUp->repair_action);
        $this->assertSame('Driver LED 50W', $followUp->replaced_components);
        $this->assertSame(TicketStatus::Resolved, $followUp->status_after);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
    }

    public function test_teknisi_cannot_update_another_technicians_follow_up_note(): void
    {
        $author = User::factory()->teknisi()->create();
        $other = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create();
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $author->id,
            'inspection_result' => 'Catatan asli.',
        ]);

        $this->actingAs($other)->put(
            route('fault-tickets.follow-ups.update', [$ticket, $followUp]),
            [
                'inspection_result' => 'Diubah orang lain.',
                'inspected_at' => now()->format('Y-m-d H:i:s'),
            ],
        )->assertForbidden();

        $this->assertSame('Catatan asli.', $followUp->fresh()->inspection_result);
    }

    public function test_pengelola_and_guest_cannot_update_ticket_status_or_follow_up(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $ticket = FaultTicket::factory()->open()->create();
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
        ]);

        $this->patch(route('fault-tickets.status.update', $ticket), [
            'status' => TicketStatus::Resolved->value,
        ])->assertRedirect(route('login'));

        $this->actingAs($pengelola)->patch(route('fault-tickets.status.update', $ticket), [
            'status' => TicketStatus::Resolved->value,
        ])->assertForbidden();

        $this->actingAs($pengelola)->put(route('fault-tickets.follow-ups.update', [$ticket, $followUp]), [
            'inspection_result' => 'Tidak diizinkan',
            'inspected_at' => now()->format('Y-m-d H:i:s'),
        ])->assertForbidden();
    }

    public function test_show_page_displays_resolve_and_edit_follow_up_controls(): void
    {
        $teknisi = User::factory()->teknisi()->create();
        $ticket = FaultTicket::factory()->inProgress()->create([
            'assigned_to' => $teknisi->id,
        ]);
        $followUp = TicketFollowUp::factory()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
        ]);

        $this->actingAs($teknisi)->get(route('fault-tickets.show', $ticket))
            ->assertOk()
            ->assertSee('btn-resolve-ticket')
            ->assertSee('btn-update-ticket-status')
            ->assertSee('btn-edit-follow-up-'.$followUp->id);
    }
}
