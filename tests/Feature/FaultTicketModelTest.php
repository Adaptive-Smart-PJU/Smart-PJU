<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\FaultTicket;
use App\Models\Lamp;
use App\Models\TicketFollowUp;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaultTicketModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_fault_ticket_belongs_to_lamp_and_users_and_has_follow_ups(): void
    {
        $lamp = Lamp::factory()->create();
        $pengelola = User::factory()->pengelola()->create();
        $teknisi = User::factory()->teknisi()->create();

        $ticket = FaultTicket::factory()->open()->create([
            'lamp_id' => $lamp->id,
            'reported_by' => $pengelola->id,
            'assigned_to' => $teknisi->id,
        ]);

        $followUp = TicketFollowUp::factory()->resolved()->create([
            'fault_ticket_id' => $ticket->id,
            'technician_id' => $teknisi->id,
            'inspection_result' => 'Driver LED putus karena lonjakan tegangan.',
            'repair_action' => 'Mengganti driver LED dan menguji nyala lampu.',
            'replaced_components' => 'Driver LED 100W',
        ]);

        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertTrue($ticket->lamp->is($lamp));
        $this->assertTrue($ticket->reporter->is($pengelola));
        $this->assertTrue($ticket->assignee->is($teknisi));
        $this->assertTrue($lamp->faultTickets->contains($ticket));
        $this->assertTrue($teknisi->assignedFaultTickets->contains($ticket));
        $this->assertTrue($pengelola->reportedFaultTickets->contains($ticket));

        $this->assertSame(TicketStatus::Resolved, $followUp->status_after);
        $this->assertTrue($followUp->faultTicket->is($ticket));
        $this->assertTrue($followUp->technician->is($teknisi));
        $this->assertTrue($ticket->followUps->contains($followUp));
        $this->assertTrue($ticket->latestFollowUp->is($followUp));
        $this->assertTrue($teknisi->ticketFollowUps->contains($followUp));
    }

    public function test_database_seeder_creates_at_least_three_open_fault_tickets_linked_to_lamps(): void
    {
        $this->seed(DatabaseSeeder::class);

        $openTickets = FaultTicket::open()->with('lamp')->get();

        $this->assertGreaterThanOrEqual(3, $openTickets->count());
        foreach ($openTickets as $ticket) {
            $this->assertNotNull($ticket->lamp);
            $this->assertSame(TicketStatus::Open, $ticket->status);
        }
    }
}
