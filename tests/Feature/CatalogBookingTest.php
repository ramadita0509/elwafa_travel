<?php

namespace Tests\Feature;

use App\Actions\Bookings\ApproveBookingPayment;
use App\Enums\BookingStatus;
use App\Enums\CatalogProductType;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Models\Booking;
use App\Models\CatalogProduct;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_books_a_paket_la_and_pays_the_group_price(): void
    {
        $product = CatalogProduct::factory()->create(['min_pax' => 10, 'price_per_pax' => 10_000_000]);

        $customer = Customer::factory()->create();
        $this->actingAs($customer)->get(route('catalog-bookings.create', $product))->assertOk();

        $response = $this->actingAs($customer)
            ->post(route('catalog-bookings.store', $product), $this->payload(10));

        $booking = Booking::sole();
        $response->assertRedirect(route('bookings.show', $booking));
        $this->assertTrue($booking->bookable->is($product));
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertSame(10, $booking->adult_count);
        $this->assertSame(97_000_000, $booking->total_price);
        $this->assertSame(10, $booking->passengers()->count());
        $this->get(route('bookings.show', $booking))->assertOk();
        $this->get(route('bookings.index'))->assertOk();
    }

    public function test_an_admin_approves_a_catalog_booking_and_the_customer_downloads_its_invoice(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->for(CatalogProduct::factory()->create(['title' => 'Visa Jepang', 'type' => CatalogProductType::Visa, 'region' => 'jepang']), 'bookable')->create();

        app(ApproveBookingPayment::class)->handle($booking, User::factory()->admin()->create());

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->actingAs($customer)->get(route('bookings.invoice', $booking->code))->assertOk();
        $this->actingAs($customer)->get(route('bookings.invoice.download', $booking->code))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_a_booking_below_the_minimum_pax_is_refused(): void
    {
        $product = CatalogProduct::factory()->create(['min_pax' => 10]);

        $this->actingAs(Customer::factory()->create())
            ->post(route('catalog-bookings.store', $product), $this->payload(5))
            ->assertSessionHasErrors(['passengers' => 'Minimal 10 pax untuk produk ini.']);

        $this->assertDatabaseEmpty('bookings');
    }

    public function test_cancelling_a_catalog_booking_needs_no_seat_release(): void
    {
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->for(CatalogProduct::factory()->create(), 'bookable')->create();

        $this->actingAs($customer)->post(route('bookings.cancel', $booking))->assertRedirect();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
    }

    public function test_admins_filter_bookings_by_product_type(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $flight = Booking::factory()->for(FlightTicket::factory()->create(), 'bookable')->create();
        $group = Booking::factory()->for(FlightTicket::factory()->create(['group_region' => 'asia', 'min_pax' => 10]), 'bookable')->create();
        $paketLa = Booking::factory()->for(CatalogProduct::factory()->create(), 'bookable')->create();

        Livewire::test(ListBookings::class)
            ->filterTable('product_type', 'group')
            ->assertCanSeeTableRecords([$group])
            ->assertCanNotSeeTableRecords([$flight, $paketLa])
            ->filterTable('product_type', 'flight_ticket')
            ->assertCanSeeTableRecords([$flight])
            ->assertCanNotSeeTableRecords([$group, $paketLa]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(int $pax): array
    {
        return [
            'contact_name' => 'Ahmad Fauzi',
            'contact_phone' => '081234567890',
            'passengers' => [
                ['type' => 'adult', 'title' => 'Tuan', 'first_name' => 'Ahmad'],
                ...array_fill(0, $pax - 1, ['type' => 'adult', 'title' => '', 'first_name' => '']),
            ],
        ];
    }
}
