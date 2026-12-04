<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_requires_a_token(): void
    {
        $ticket = FlightTicket::factory()->create();

        $this->postJson("/api/v1/flight-tickets/{$ticket->id}/bookings", [])->assertUnauthorized();
        $this->getJson('/api/v1/bookings')->assertUnauthorized();
    }

    public function test_an_unverified_customer_cannot_book_through_the_api(): void
    {
        Sanctum::actingAs(Customer::factory()->unverified()->create());
        $ticket = FlightTicket::factory()->create();

        $this->postJson("/api/v1/flight-tickets/{$ticket->id}/bookings", [
            'contact_name' => 'Ahmad Fauzi',
            'contact_phone' => '081234567890',
            'passengers' => [['type' => 'adult', 'title' => 'Tuan', 'first_name' => 'Ahmad']],
        ])->assertForbidden();

        $this->assertDatabaseEmpty('bookings');
    }

    public function test_a_customer_books_a_flight_through_the_api(): void
    {
        Sanctum::actingAs($customer = Customer::factory()->create());
        $ticket = FlightTicket::factory()->create(['price_adult' => 14_500_000]);

        $response = $this->postJson("/api/v1/flight-tickets/{$ticket->id}/bookings", [
            'contact_name' => 'Ahmad Fauzi',
            'contact_phone' => '081234567890',
            'passengers' => [['type' => 'adult', 'title' => 'Tuan', 'first_name' => 'Ahmad', 'last_name' => 'Fauzi']],
        ]);

        $booking = Booking::sole();
        $response->assertCreated()
            ->assertJsonPath('data.code', $booking->code)
            ->assertJsonPath('data.status.value', 'pending_payment')
            ->assertJsonPath('data.amount_due', 14_500_000 + $booking->unique_code)
            ->assertJsonPath('data.product.id', $ticket->id)
            ->assertJsonPath('data.passengers.0.full_name', 'Tuan Ahmad Fauzi');
        $this->assertTrue($booking->customer->is($customer));
        $this->assertSame(1, $ticket->fresh()->booked_seats);
    }

    public function test_umroh_booking_validation_errors_are_returned_as_json(): void
    {
        Sanctum::actingAs(Customer::factory()->create());
        $package = UmrohPackage::factory()->create();

        $response = $this->postJson("/api/v1/umroh-packages/{$package->id}/bookings", ['contact_name' => 'Siti']);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'room_type' => 'Tipe kamar wajib diisi.',
            'passengers' => 'Jamaah wajib diisi.',
        ]);
    }

    public function test_a_customer_lists_only_their_own_bookings(): void
    {
        Sanctum::actingAs($customer = Customer::factory()->create());
        $own = Booking::factory()->for($customer)->create();
        Booking::factory()->for(Customer::factory())->create();

        $this->getJson('/api/v1/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', $own->code);
    }

    public function test_another_customers_booking_is_not_found(): void
    {
        $booking = Booking::factory()->for(Customer::factory())->create();
        Sanctum::actingAs(Customer::factory()->create());

        $this->getJson("/api/v1/bookings/{$booking->code}")->assertNotFound();
        $this->postJson("/api/v1/bookings/{$booking->code}/cancel")->assertNotFound();
        $this->postJson("/api/v1/bookings/{$booking->code}/payment-proofs", $this->receiptPayload())->assertNotFound();
        $this->assertSame(BookingStatus::PendingPayment, $booking->fresh()->status);
    }

    public function test_a_customer_uploads_a_receipt_through_the_api(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($customer = Customer::factory()->create());
        $booking = Booking::factory()->for($customer)->create();

        $response = $this->postJson("/api/v1/bookings/{$booking->code}/payment-proofs", $this->receiptPayload());

        $response->assertCreated()
            ->assertJsonPath('data.status.value', 'waiting_verification')
            ->assertJsonPath('data.payment_proofs.0.status.value', 'pending')
            ->assertJsonMissingPath('data.payment_proofs.0.file_path');
        Storage::disk('local')->assertExists($booking->paymentProofs()->sole()->file_path);
    }

    public function test_a_customer_cancels_an_unpaid_booking_through_the_api(): void
    {
        Sanctum::actingAs($customer = Customer::factory()->create());
        $booking = Booking::factory()->for($customer)->create();

        $this->postJson("/api/v1/bookings/{$booking->code}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'cancelled')
            ->assertJsonPath('data.can_cancel', false);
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
