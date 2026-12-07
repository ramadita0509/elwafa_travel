<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\User;
use App\Notifications\BookingCustomerUpdate;
use App\Notifications\BookingReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FlightBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_sign_in_before_booking(): void
    {
        $ticket = FlightTicket::factory()->create();

        $this->get("/tiket-pesawat/{$ticket->slug}/pesan")->assertRedirect('/login');
        $this->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload())->assertRedirect('/login');
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_customers_must_verify_their_email_before_booking(): void
    {
        $customer = Customer::factory()->unverified()->create();
        $ticket = FlightTicket::factory()->create();

        $this->actingAs($customer)->get("/tiket-pesawat/{$ticket->slug}/pesan")->assertRedirect(route('verification.notice'));
        $this->actingAs($customer)->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload())->assertRedirect(route('verification.notice'));
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_booking_uses_opaque_ticket_slugs_after_legacy_pnr_urls_are_rotated(): void
    {
        $customer = Customer::factory()->create();
        $ticket = FlightTicket::factory()->create(['pnr' => 'ABC123']);
        $legacySlug = 'sv-abc123';

        $this->assertStringNotContainsString('abc123', strtolower($ticket->slug));

        $ticket->forceFill(['slug' => $legacySlug])->save();
        $migration = require database_path('migrations/2026_12_05_151332_rotate_flight_ticket_slugs_to_opaque_identifiers.php');
        $migration->up();
        $ticket->refresh();

        $this->assertNotSame($legacySlug, $ticket->slug);
        $this->assertStringNotContainsString('abc123', strtolower($ticket->slug));

        $this->actingAs($customer)->get("/tiket-pesawat/{$legacySlug}/pesan")->assertNotFound();
        $this->get("/tiket-pesawat/{$ticket->slug}/pesan")->assertOk();
    }

    public function test_a_new_booking_emails_admins_and_sends_a_payment_reminder_to_the_customer(): void
    {
        Notification::fake();
        $this->freezeSecond();
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $ticket = FlightTicket::factory()->create();

        $this->actingAs($customer)->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload());

        $booking = Booking::sole();
        Notification::assertSentTo($admin, BookingReceived::class, function (BookingReceived $notification) use ($admin, $booking): bool {
            $mail = $notification->toMail($admin);

            return $notification->booking->is($booking)
                && str_contains($mail->subject, $booking->code)
                && str_contains((string) $mail->render(), number_format($booking->amountDue(), 0, ',', '.'));
        });
        Notification::assertNotSentTo($customer, BookingReceived::class);
        Notification::assertSentTo($customer, BookingCustomerUpdate::class, function (BookingCustomerUpdate $notification, array $channels): bool {
            return $channels === ['database']
                && $notification->title === 'Menunggu pembayaran'
                && str_contains($notification->message, 'Silakan segera transfer');
        });
        Notification::assertSentOnDemand(BookingCustomerUpdate::class, function (BookingCustomerUpdate $notification, array $channels, AnonymousNotifiable $notifiable) use ($booking): bool {
            $mail = $notification->toMail($notifiable);

            return $channels === ['mail']
                && $notifiable->routes['mail'] === 'ahmad@example.com'
                && str_contains($mail->subject, $booking->code)
                && str_contains($notification->message, number_format($booking->amountDue(), 0, ',', '.'))
                && str_contains($notification->message, $booking->expires_at->format('d/m/Y H:i'))
                && str_contains($mail->render(), 'Lihat detail pesanan');
        });
    }

    public function test_booking_payment_reminder_uses_customer_email_when_contact_email_is_missing(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create(['email' => 'akun@example.com']);
        $ticket = FlightTicket::factory()->create();
        $payload = $this->payload();
        $payload['contact_email'] = null;

        $this->actingAs($customer)->post("/tiket-pesawat/{$ticket->slug}/pesan", $payload);

        Notification::assertSentOnDemand(BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels, AnonymousNotifiable $notifiable): bool => $channels === ['mail'] && $notifiable->routes['mail'] === $customer->email);
    }

    public function test_a_customer_books_seats_and_they_are_held(): void
    {
        $this->freezeSecond();
        $customer = Customer::factory()->create();
        $ticket = FlightTicket::factory()->create([
            'departure_date' => now()->addMonths(2),
            'total_seats' => 10,
            'price_adult' => 14_500_000,
            'price_child' => 12_000_000,
            'price_infant' => 2_000_000,
        ]);

        $response = $this->actingAs($customer)->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            $this->passenger('adult'),
            $this->passenger('adult'),
            $this->passenger('child', now()->subYears(5)->toDateString()),
            $this->passenger('infant', now()->subMonths(8)->toDateString()),
        ]));

        $booking = Booking::sole();
        $response->assertRedirect("/booking-saya/{$booking->code}");

        $this->assertTrue($booking->customer->is($customer));
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertSame(2 * 14_500_000 + 12_000_000 + 2_000_000, $booking->total_price);
        $this->assertSame([2, 1, 1], [$booking->adult_count, $booking->child_count, $booking->infant_count]);
        $this->assertTrue($booking->expires_at->equalTo(now()->addHour()));
        $this->assertCount(4, $booking->passengers);
        $this->assertSame(3, $ticket->fresh()->booked_seats);
    }

    public function test_the_payment_window_ends_at_the_ticket_payment_deadline(): void
    {
        $this->travelTo(now()->setTime(23, 30));
        $ticket = FlightTicket::factory()->create(['payment_deadline' => today()]);

        $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload());

        $this->assertSame(today()->endOfDay()->toDateTimeString(), Booking::sole()->expires_at->toDateTimeString());
    }

    public function test_a_booking_cannot_take_more_seats_than_are_left(): void
    {
        $ticket = FlightTicket::factory()->create(['total_seats' => 1]);

        $response = $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            $this->passenger('adult'),
            $this->passenger('adult'),
        ]));

        $response->assertSessionHasErrors(['passengers' => 'Sisa seat tinggal 1. Kurangi jumlah penumpang.']);
        $this->assertDatabaseEmpty('bookings');
        $this->assertSame(0, $ticket->fresh()->booked_seats);
    }

    public function test_a_departed_ticket_cannot_be_booked(): void
    {
        $ticket = FlightTicket::factory()->departed()->create();

        $response = $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload());

        $response->assertSessionHasErrors(['passengers' => 'Maaf, produk ini sudah tidak bisa dipesan.']);
        $this->assertDatabaseEmpty('bookings');
    }

    public function test_infants_cannot_be_booked_when_the_ticket_has_no_infant_price(): void
    {
        $ticket = FlightTicket::factory()->create(['price_infant' => null]);

        $response = $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            $this->passenger('adult'),
            $this->passenger('infant', now()->subMonths(6)->toDateString()),
        ]));

        $response->assertSessionHasErrors(['passengers' => 'Penumpang Bayi tidak bisa dipesan online untuk tiket ini.']);
        $this->assertSame(0, $ticket->fresh()->booked_seats);
    }

    public function test_every_infant_needs_an_accompanying_adult(): void
    {
        $ticket = FlightTicket::factory()->create(['price_infant' => 2_000_000]);

        $response = $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            $this->passenger('adult'),
            $this->passenger('infant', now()->subMonths(6)->toDateString()),
            $this->passenger('infant', now()->subMonths(6)->toDateString()),
        ]));

        $response->assertSessionHasErrors(['passengers' => 'Setiap bayi harus didampingi 1 penumpang dewasa.']);
    }

    public function test_a_child_must_be_two_to_eleven_on_the_departure_date(): void
    {
        $ticket = FlightTicket::factory()->create(['departure_date' => now()->addMonths(2)]);

        $response = $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            $this->passenger('adult'),
            $this->passenger('child', now()->subYears(13)->toDateString()),
        ]));

        $response->assertSessionHasErrors(['passengers.1.birth_date' => 'Anak harus berusia 2–11 tahun saat berangkat.']);
    }

    public function test_only_the_lead_jamaah_needs_to_fill_in_details_for_the_group(): void
    {
        $ticket = FlightTicket::factory()->create(['total_seats' => 10, 'booked_seats' => 0]);

        $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            [...$this->passenger('adult'), 'first_name' => 'Ahmad'],
            ['type' => 'adult', 'title' => '', 'first_name' => ''],
            ['type' => 'child', 'title' => '', 'first_name' => ''],
        ]))->assertSessionHasNoErrors();

        $booking = Booking::sole();
        $this->assertSame(2, $booking->adult_count);
        $this->assertSame(1, $booking->child_count);
        $this->assertSame(['Ahmad', 'Jamaah 2 (rombongan Ahmad)', 'Jamaah 3 (rombongan Ahmad)'], $booking->passengers()->orderBy('id')->pluck('first_name')->all());
        $this->assertSame(3, $ticket->fresh()->booked_seats);
    }

    public function test_a_group_ticket_booking_needs_the_minimum_group_size(): void
    {
        $ticket = FlightTicket::factory()->create(['group_region' => 'umroh', 'min_pax' => 10]);

        $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            $this->passenger('adult'),
            $this->passenger('adult'),
        ]))->assertSessionHasErrors(['passengers' => 'Tiket group ini minimal 10 pax.']);

        $this->assertDatabaseEmpty('bookings');
    }

    public function test_the_lead_jamaah_name_is_required(): void
    {
        $ticket = FlightTicket::factory()->create();

        $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", $this->payload([
            ['type' => 'adult', 'title' => 'Tuan', 'first_name' => ''],
        ]))->assertSessionHasErrors(['passengers.0.first_name' => 'Nama depan wajib diisi.']);
    }

    public function test_required_booking_fields_are_reported_in_indonesian(): void
    {
        $ticket = FlightTicket::factory()->create();

        $response = $this->actingAs(Customer::factory()->create())->post("/tiket-pesawat/{$ticket->slug}/pesan", []);

        $response->assertSessionHasErrors([
            'contact_name' => 'Nama pemesan wajib diisi.',
            'contact_phone' => 'Nomor WhatsApp wajib diisi.',
            'passengers' => 'Penumpang wajib diisi.',
        ]);
    }

    /**
     * @param  list<array<string, string|null>>|null  $passengers
     * @return array<string, mixed>
     */
    private function payload(?array $passengers = null): array
    {
        return [
            'contact_name' => 'Ahmad Fauzi',
            'contact_phone' => '081234567890',
            'contact_email' => 'ahmad@example.com',
            'passengers' => $passengers ?? [$this->passenger('adult')],
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private function passenger(string $type, ?string $birthDate = null): array
    {
        return [
            'type' => $type,
            'title' => $type === 'adult' ? 'Tuan' : 'Master',
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birth_date' => $birthDate,
        ];
    }
}
