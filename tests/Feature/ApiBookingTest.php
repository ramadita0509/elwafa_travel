<?php

namespace Tests\Feature;

use App\Actions\Bookings\ApproveBookingPayment;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\CatalogProduct;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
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

    public function test_a_group_flight_is_booked_with_only_the_leads_details(): void
    {
        Sanctum::actingAs(Customer::factory()->create());
        $ticket = FlightTicket::factory()->create(['group_region' => 'asia', 'min_pax' => 3, 'price_adult' => 5_000_000]);

        $response = $this->postJson("/api/v1/flight-tickets/{$ticket->id}/bookings", $this->groupPayload(3));

        $response->assertCreated()
            ->assertJsonPath('data.adult_count', 3)
            ->assertJsonPath('data.passengers.1.full_name', '- Jamaah 2 (rombongan Ahmad)');
        $this->assertSame(3, $ticket->fresh()->booked_seats);
    }

    public function test_a_group_flight_below_its_minimum_pax_is_refused_with_422(): void
    {
        Sanctum::actingAs(Customer::factory()->create());
        $ticket = FlightTicket::factory()->create(['group_region' => 'asia', 'min_pax' => 10]);

        $this->postJson("/api/v1/flight-tickets/{$ticket->id}/bookings", $this->groupPayload(3))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['passengers' => 'Tiket group ini minimal 10 pax.']);
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_a_customer_books_a_paket_la_through_the_api_at_the_group_price(): void
    {
        Sanctum::actingAs($customer = Customer::factory()->create());
        $product = CatalogProduct::factory()->create(['min_pax' => 10, 'price_per_pax' => 10_000_000]);

        $response = $this->postJson("/api/v1/catalog-products/{$product->slug}/bookings", $this->groupPayload(10));

        $booking = Booking::sole();
        $response->assertCreated()
            ->assertJsonPath('data.code', $booking->code)
            ->assertJsonPath('data.product.type', 'catalog_product')
            ->assertJsonPath('data.total_price', 97_000_000);
        $this->assertTrue($booking->customer->is($customer));
        $this->assertTrue($booking->bookable->is($product));
    }

    public function test_a_paket_la_below_its_minimum_pax_is_refused_with_422(): void
    {
        Sanctum::actingAs(Customer::factory()->create());
        $product = CatalogProduct::factory()->create(['min_pax' => 10]);

        $this->postJson("/api/v1/catalog-products/{$product->slug}/bookings", $this->groupPayload(5))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['passengers' => 'Minimal 10 pax untuk produk ini.']);
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_a_hidden_catalog_product_cannot_be_booked(): void
    {
        Sanctum::actingAs(Customer::factory()->create());
        $product = CatalogProduct::factory()->inactive()->create(['min_pax' => 5]);

        $this->postJson("/api/v1/catalog-products/{$product->slug}/bookings", $this->groupPayload(5))->assertNotFound();
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_a_customer_downloads_the_invoice_of_a_paid_booking_through_the_api(): void
    {
        Notification::fake();
        Sanctum::actingAs($customer = Customer::factory()->create());
        $booking = Booking::factory()->for($customer)->create();

        $this->getJson("/api/v1/bookings/{$booking->code}")->assertJsonPath('data.invoice_available', false);
        $this->get("/api/v1/bookings/{$booking->code}/invoice")->assertNotFound();

        app(ApproveBookingPayment::class)->handle($booking, User::factory()->admin()->create());

        $this->getJson("/api/v1/bookings/{$booking->code}")->assertJsonPath('data.invoice_available', true);
        $this->get("/api/v1/bookings/{$booking->code}/invoice")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_another_customers_invoice_is_not_found(): void
    {
        Notification::fake();
        $booking = Booking::factory()->for(Customer::factory())->create();
        app(ApproveBookingPayment::class)->handle($booking, User::factory()->admin()->create());
        Sanctum::actingAs(Customer::factory()->create());

        $this->get("/api/v1/bookings/{$booking->code}/invoice")->assertNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function groupPayload(int $pax): array
    {
        return [
            'contact_name' => 'Ahmad Fauzi',
            'contact_phone' => '081234567890',
            'passengers' => [
                ['type' => 'adult', 'title' => 'Tuan', 'first_name' => 'Ahmad'],
                ...array_fill(0, $pax - 1, ['type' => 'adult']),
            ],
        ];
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
