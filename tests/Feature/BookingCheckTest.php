<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BookingCheckTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['0812-3456-7890'], 'formatted local number')]
    #[TestWith(['+62 812 3456 7890'], 'international number')]
    public function test_a_guest_sees_the_status_with_the_code_and_whatsapp_number(string $phone): void
    {
        $booking = Booking::factory()->create(['contact_phone' => '081234567890', 'total_price' => 14_500_000, 'unique_code' => 12]);

        $response = $this->post('/cek-booking', ['code' => strtolower($booking->code), 'phone' => $phone]);

        $response->assertRedirect("/cek-booking/{$booking->code}");
        $this->get("/cek-booking/{$booking->code}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Check')
                ->where('booking.status.value', 'pending_payment')
                ->where('booking.amount_due', 14_500_012)
                ->missing('booking.contact_phone')
                ->missing('booking.passengers'));
    }

    public function test_a_wrong_number_does_not_reveal_the_booking(): void
    {
        $booking = Booking::factory()->create(['contact_phone' => '081234567890']);

        $response = $this->from('/')->post('/cek-booking', ['code' => $booking->code, 'phone' => '089999999999']);

        $response->assertRedirect('/')->assertSessionHasErrors(['code' => 'Booking tidak ditemukan. Periksa lagi kode booking dan nomor WhatsApp.']);
        $this->get("/cek-booking/{$booking->code}")->assertNotFound();
    }

    public function test_the_status_page_needs_a_successful_check_first(): void
    {
        $booking = Booking::factory()->create();

        $this->get("/cek-booking/{$booking->code}")->assertNotFound();
    }

    public function test_the_owner_is_sent_to_the_full_booking_page(): void
    {
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->create();

        $this->actingAs($customer)->get("/cek-booking/{$booking->code}")->assertRedirect("/booking-saya/{$booking->code}");
    }
}
