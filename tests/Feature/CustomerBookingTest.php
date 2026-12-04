<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Enums\UserRole;
use App\Models\BankAccount;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use App\Models\User;
use App\Notifications\PaymentProofSubmitted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_see_only_their_own_bookings(): void
    {
        $customer = Customer::factory()->create();
        $own = Booking::factory()->for($customer)->create();
        Booking::factory()->for(Customer::factory())->create();

        $response = $this->actingAs($customer)->get('/booking-saya');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Index')
            ->has('bookings.data', 1)
            ->where('bookings.data.0.code', $own->code));
    }

    public function test_a_booking_page_shows_the_amount_and_active_bank_accounts(): void
    {
        $customer = Customer::factory()->create();
        $ticket = FlightTicket::factory()->roundTrip()->create([
            'departure_flight_number' => 'GA 144',
            'departure_time' => '17:20:00',
            'arrival_time' => '22:55:00',
            'transit' => 'JED',
            'return_flight_number' => 'GA 145',
            'return_departure_time' => '01:30:00',
            'return_arrival_time' => '06:45:00',
        ]);
        $booking = Booking::factory()->for($customer)->for($ticket, 'bookable')->create(['total_price' => 14_500_000, 'unique_code' => 123]);
        $account = BankAccount::factory()->create();
        BankAccount::factory()->create(['is_active' => false]);

        $response = $this->actingAs($customer)->get("/booking-saya/{$booking->code}");

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Bookings/Show')
            ->where('booking.amount_due', 14_500_123)
            ->where('booking.product.departure_time', '17:20')
            ->where('booking.product.arrival_time', '22:55')
            ->where('booking.product.transit', 'JED')
            ->where('booking.product.return_departure_time', '01:30')
            ->where('booking.product.return_arrival_time', '06:45')
            ->where('booking.accepts_payment_proof', true)
            ->has('booking.passengers', 0)
            ->has('booking.payment_proofs', 0)
            ->has('bankAccounts', 1)
            ->where('bankAccounts.0.account_number', $account->account_number));
    }

    public function test_the_pnr_is_shown_only_once_the_booking_is_paid(): void
    {
        $customer = Customer::factory()->create();
        $ticket = FlightTicket::factory()->create(['pnr' => 'ABC123']);
        $unpaid = Booking::factory()->for($customer)->for($ticket, 'bookable')->waitingVerification()->create();
        $paid = Booking::factory()->for($customer)->for($ticket, 'bookable')->paid()->create();

        $this->actingAs($customer)->get("/booking-saya/{$unpaid->code}")
            ->assertInertia(fn (Assert $page) => $page->where('booking.pnr', null));
        $this->actingAs($customer)->get("/booking-saya/{$paid->code}")
            ->assertInertia(fn (Assert $page) => $page->where('booking.pnr', 'ABC123'));
    }

    public function test_a_paid_booking_shows_no_pnr_until_the_admin_fills_it_in(): void
    {
        $customer = Customer::factory()->create();
        $package = UmrohPackage::factory()->create(['pnr' => null]);
        $booking = Booking::factory()->for($customer)->for($package, 'bookable')->paid()->create();

        $this->actingAs($customer)->get("/booking-saya/{$booking->code}")
            ->assertInertia(fn (Assert $page) => $page->where('booking.pnr', null));
    }

    public function test_a_paid_flight_invoice_includes_both_legs_times_and_transit(): void
    {
        $customer = Customer::factory()->create();
        $ticket = FlightTicket::factory()->roundTrip()->create([
            'origin_code' => 'UPG',
            'destination_code' => 'MED',
            'departure_date' => '2027-02-17',
            'departure_flight_number' => 'GA 144',
            'departure_time' => '17:20:00',
            'arrival_time' => '22:55:00',
            'transit' => 'JED',
            'return_date' => '2027-03-01',
            'return_flight_number' => 'GA 145',
            'return_departure_time' => '01:30:00',
            'return_arrival_time' => '06:45:00',
        ]);
        $booking = Booking::factory()->for($customer)->for($ticket, 'bookable')->paid()->create();

        $this->actingAs($customer)->get("/booking-saya/{$booking->code}/invoice")
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking.product.departure_flight_number', 'GA 144')
                ->where('booking.product.departure_time', '17:20')
                ->where('booking.product.arrival_time', '22:55')
                ->where('booking.product.transit', 'JED')
                ->where('booking.product.return_date', '2027-03-01')
                ->where('booking.product.return_flight_number', 'GA 145')
                ->where('booking.product.return_departure_time', '01:30')
                ->where('booking.product.return_arrival_time', '06:45'));
    }

    public function test_another_customers_booking_is_not_found(): void
    {
        $booking = Booking::factory()->for(Customer::factory())->create();
        $intruder = Customer::factory()->create();

        $this->actingAs($intruder)->get("/booking-saya/{$booking->code}")->assertNotFound();
        $this->actingAs($intruder)->post("/booking-saya/{$booking->code}/batal")->assertNotFound();
        $this->actingAs($intruder)->post("/booking-saya/{$booking->code}/bukti-transfer", $this->receiptPayload())->assertNotFound();
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
    }

    public function test_uploading_a_receipt_sends_the_booking_for_verification(): void
    {
        Storage::fake('local');
        Notification::fake();
        $customer = Customer::factory()->create();
        $admin = User::factory()->admin()->create();
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $booking = Booking::factory()->for($customer)->create();

        $response = $this->actingAs($customer)->post("/booking-saya/{$booking->code}/bukti-transfer", $this->receiptPayload());

        $response->assertRedirect("/booking-saya/{$booking->code}");
        $this->assertSame(BookingStatus::WaitingVerification, $booking->fresh()->status);

        $proof = $booking->paymentProofs()->sole();
        $this->assertSame(PaymentProofStatus::Pending, $proof->status);
        $this->assertSame('BCA', $proof->sender_bank);
        Storage::disk('local')->assertExists($proof->file_path);
        Notification::assertSentTo($admin, PaymentProofSubmitted::class, fn (PaymentProofSubmitted $notification, array $channels): bool => $channels === ['mail']);
        Notification::assertSentTo($superAdmin, PaymentProofSubmitted::class, fn (PaymentProofSubmitted $notification, array $channels): bool => $channels === ['mail']);
        Notification::assertNotSentTo($customer, PaymentProofSubmitted::class);
    }

    public function test_a_receipt_is_refused_after_the_payment_window_closes(): void
    {
        Storage::fake('local');
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->overdue()->create();

        $response = $this->actingAs($customer)->post("/booking-saya/{$booking->code}/bukti-transfer", $this->receiptPayload());

        $response->assertForbidden();
        $this->assertSame(0, $booking->paymentProofs()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_receipt_must_be_an_image(): void
    {
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->create();

        $response = $this->actingAs($customer)->post("/booking-saya/{$booking->code}/bukti-transfer", [
            ...$this->receiptPayload(),
            'receipt' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors(['receipt' => 'Bukti transfer harus berupa gambar.']);
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
    }

    public function test_cancelling_an_unpaid_booking_releases_its_seats(): void
    {
        $customer = Customer::factory()->create();
        $ticket = FlightTicket::factory()->create(['total_seats' => 40]);
        $ticket->forceFill(['booked_seats' => 2])->save();
        $booking = Booking::factory()->for($customer)->for($ticket, 'bookable')->create(['adult_count' => 2]);

        $response = $this->actingAs($customer)->post("/booking-saya/{$booking->code}/batal");

        $response->assertRedirect("/booking-saya/{$booking->code}");
        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(0, $ticket->fresh()->booked_seats);
    }

    public function test_a_booking_waiting_for_verification_cannot_be_cancelled_by_the_customer(): void
    {
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->waitingVerification()->create();

        $this->actingAs($customer)->post("/booking-saya/{$booking->code}/batal")->assertForbidden();

        $this->assertSame(BookingStatus::WaitingVerification, $booking->fresh()->status);
    }

    /**
     * @return array<string, mixed>
     */
    private function receiptPayload(): array
    {
        return [
            'receipt' => UploadedFile::fake()->image('bukti.jpg'),
            'sender_bank' => 'BCA',
            'sender_name' => 'Ahmad Fauzi',
        ];
    }
}
