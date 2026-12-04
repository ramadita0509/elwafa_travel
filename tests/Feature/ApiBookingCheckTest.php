<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\UmrohPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ApiBookingCheckTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['0812-3456-7890'], 'formatted local number')]
    #[TestWith(['+62 812 3456 7890'], 'international number')]
    public function test_a_guest_checks_booking_status_without_logging_in(string $phone): void
    {
        $booking = Booking::factory()->create([
            'contact_phone' => '081234567890',
            'adult_count' => 2,
            'child_count' => 1,
            'infant_count' => 0,
            'total_price' => 14_500_000,
            'unique_code' => 12,
        ]);

        $response = $this->postJson('/api/v1/bookings/check', [
            'code' => strtolower($booking->code),
            'phone' => $phone,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.code', $booking->code)
            ->assertJsonPath('data.status.value', 'pending_payment')
            ->assertJsonPath('data.passenger_count', 3)
            ->assertJsonPath('data.amount_due', 14_500_012)
            ->assertJsonPath('data.product.type', 'flight_ticket')
            ->assertJsonMissingPath('data.contact_name')
            ->assertJsonMissingPath('data.contact_phone')
            ->assertJsonMissingPath('data.contact_email')
            ->assertJsonMissingPath('data.passengers');
    }

    public function test_it_returns_umroh_product_summary_and_paid_timestamp(): void
    {
        $package = UmrohPackage::factory()->create(['name' => 'Umroh Hemat Februari']);
        $booking = Booking::factory()->for($package, 'bookable')->create([
            'contact_phone' => '081234567890',
            'status' => BookingStatus::Paid,
            'paid_at' => now(),
        ]);

        $this->postJson('/api/v1/bookings/check', [
            'code' => $booking->code,
            'phone' => '081234567890',
        ])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'paid')
            ->assertJsonPath('data.product.type', 'umroh_package')
            ->assertJsonPath('data.product.title', 'Umroh Hemat Februari')
            ->assertJsonPath('data.paid_at', $booking->paid_at->toIso8601String());
    }

    public function test_a_wrong_phone_or_unknown_code_returns_validation_error(): void
    {
        $booking = Booking::factory()->create(['contact_phone' => '081234567890']);

        $this->postJson('/api/v1/bookings/check', [
            'code' => $booking->code,
            'phone' => '089999999999',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code' => 'Booking tidak ditemukan. Periksa lagi kode booking dan nomor WhatsApp.']);

        $this->postJson('/api/v1/bookings/check', [
            'code' => 'EWF-NOTFND',
            'phone' => '081234567890',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_missing_fields_return_validation_errors(): void
    {
        $this->postJson('/api/v1/bookings/check', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'code' => 'Kode booking wajib diisi.',
                'phone' => 'Nomor WhatsApp wajib diisi.',
            ]);
    }
}
