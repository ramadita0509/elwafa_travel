<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\FlightTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireBookingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_unpaid_bookings_expire_and_release_their_seats(): void
    {
        $ticket = FlightTicket::factory()->create(['total_seats' => 40]);
        $ticket->forceFill(['booked_seats' => 5])->save();
        $overdue = Booking::factory()->for($ticket, 'bookable')->overdue()->create(['adult_count' => 2]);
        $stillOpen = Booking::factory()->for($ticket, 'bookable')->create(['adult_count' => 1]);
        $awaitingCheck = Booking::factory()->for($ticket, 'bookable')->overdue()->waitingVerification()->create(['adult_count' => 2]);

        $this->artisan('bookings:expire')->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $overdue->fresh()->status);
        $this->assertSame('Gagal bayar', $overdue->fresh()->status->getLabel());
        $this->assertSame(BookingStatus::PendingPayment, $stillOpen->fresh()->status);
        $this->assertSame(BookingStatus::WaitingVerification, $awaitingCheck->fresh()->status);
        $this->assertSame(3, $ticket->fresh()->booked_seats);
    }
}
