<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Filament\Resources\FlightTickets\Pages\ListFlightTickets;
use App\Models\FlightTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FlightTicketInventoryStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_distinguish_and_filter_sold_out_tickets(): void
    {
        $this->freezeSecond();
        $available = FlightTicket::factory()->create(['total_seats' => 6, 'booked_seats' => 5]);
        $soldOut = FlightTicket::factory()->create(['total_seats' => 6, 'booked_seats' => 6]);
        $inactive = FlightTicket::factory()->create([
            'total_seats' => 6,
            'booked_seats' => 6,
            'status' => TicketStatus::Inactive,
        ]);

        $this->actingAs(User::factory()->admin()->create(), 'admin');

        Livewire::test(ListFlightTickets::class)
            ->assertCanSeeTableRecords([$available, $soldOut, $inactive])
            ->assertTableColumnStateSet('status', 'Aktif', $available)
            ->assertTableColumnStateSet('status', 'Habis', $soldOut)
            ->assertTableColumnStateSet('status', 'Nonaktif', $inactive)
            ->filterTable('status', 'sold_out')
            ->assertCanSeeTableRecords([$soldOut])
            ->assertCanNotSeeTableRecords([$available, $inactive]);
    }
}
