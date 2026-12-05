<?php

namespace Tests\Feature;

use App\Enums\PassengerType;
use App\Enums\RoomType;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\UmrohPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UmrohBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pilgrims_are_charged_the_price_of_the_chosen_room(): void
    {
        $this->freezeSecond();
        $package = UmrohPackage::factory()->create(['price_double' => 37_000_000]);

        $this->actingAs(Customer::factory()->create())->post("/paket-umroh/{$package->slug}/pesan", $this->payload('double', pilgrims: 2));

        $booking = Booking::sole();
        $this->assertSame(RoomType::Double, $booking->room_type);
        $this->assertSame(74_000_000, $booking->total_price);
        $this->assertTrue($booking->expires_at->equalTo(now()->addHour()));
        $this->assertSame(2, $booking->adult_count);
        $this->assertSame([PassengerType::Adult, PassengerType::Adult], $booking->passengers->pluck('type')->all());
        $this->assertSame(2, $package->fresh()->booked_seats);
    }

    public function test_a_room_type_without_a_price_cannot_be_booked(): void
    {
        $package = UmrohPackage::factory()->create(['price_triple' => null]);

        $response = $this->actingAs(Customer::factory()->create())->post("/paket-umroh/{$package->slug}/pesan", $this->payload('triple'));

        $response->assertSessionHasErrors(['room_type' => 'Tipe kamar ini tidak tersedia untuk paket ini.']);
        $this->assertDatabaseEmpty('bookings');
        $this->assertSame(0, $package->fresh()->booked_seats);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $roomType, int $pilgrims = 1): array
    {
        return [
            'contact_name' => 'Siti Aminah',
            'contact_phone' => '081234567890',
            'room_type' => $roomType,
            'passengers' => array_map(fn (): array => [
                'title' => 'Nyonya',
                'first_name' => fake()->firstName(),
                'last_name' => fake()->lastName(),
            ], range(1, $pilgrims)),
        ];
    }
}
