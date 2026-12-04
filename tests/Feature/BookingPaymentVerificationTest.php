<?php

namespace Tests\Feature;

use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\PaymentProof;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BookingPaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_mark_a_booking_as_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $proof = PaymentProof::factory()->create();
        $booking = $proof->booking;

        $this->actingAs($admin, 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->callAction('approvePayment')
            ->assertNotified('Booking ditandai lunas');

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertNotNull($booking->paid_at);
        $this->assertTrue($booking->verifier->is($admin));
        $this->assertSame(PaymentProofStatus::Approved, $proof->fresh()->status);
    }

    public function test_rejecting_a_receipt_reopens_the_booking_for_payment(): void
    {
        $this->freezeSecond();
        $admin = User::factory()->admin()->create();
        $proof = PaymentProof::factory()->create();
        $booking = $proof->booking;

        $this->actingAs($admin, 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->callAction('rejectPayment', data: ['reason' => 'Nominal tidak sesuai'])
            ->assertHasNoFormErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertTrue($booking->expires_at->equalTo(now()->addHours(3)));
        $this->assertSame(PaymentProofStatus::Rejected, $proof->fresh()->status);
        $this->assertSame('Nominal tidak sesuai', $proof->fresh()->rejection_reason);
    }

    public function test_a_rejection_needs_a_reason(): void
    {
        $proof = PaymentProof::factory()->create();

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        Livewire::test(ViewBooking::class, ['record' => $proof->booking->getRouteKey()])
            ->callAction('rejectPayment', data: ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        $this->assertSame(BookingStatus::WaitingVerification, $proof->booking->fresh()->status);
    }

    public function test_cancelling_returns_the_seats_once(): void
    {
        $ticket = FlightTicket::factory()->create(['total_seats' => 40]);
        $ticket->forceFill(['booked_seats' => 10])->save();
        $booking = Booking::factory()->for($ticket, 'bookable')->create(['adult_count' => 2, 'child_count' => 1, 'infant_count' => 1]);

        app(CancelBooking::class)->handle($booking);
        app(CancelBooking::class)->handle($booking);

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(7, $ticket->fresh()->booked_seats);
    }

    public function test_a_paid_booking_cannot_be_approved_again(): void
    {
        $booking = Booking::factory()->create(['status' => BookingStatus::Paid]);

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->assertActionHidden('approvePayment')
            ->assertActionHidden('rejectPayment');
    }
}
