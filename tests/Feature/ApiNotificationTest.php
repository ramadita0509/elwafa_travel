<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Notifications\BookingCustomerUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_require_a_token(): void
    {
        $this->getJson('/api/v1/notifications')->assertUnauthorized();
        $this->postJson('/api/v1/notifications/read-all')->assertUnauthorized();
    }

    public function test_a_customer_lists_only_their_own_notifications_with_the_unread_count(): void
    {
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->create();
        $this->notify($customer, $booking, 'Pembayaran diterima');
        $this->notify(Customer::factory()->create(), null, 'Pesanan orang lain');
        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Pembayaran diterima')
            ->assertJsonPath('data.0.booking_code', $booking->code)
            ->assertJsonPath('data.0.read_at', null)
            ->assertJsonPath('unread_count', 1);
    }

    public function test_a_customer_marks_one_notification_as_read_but_not_someone_elses(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();
        $this->notify($customer, null, 'Milik saya');
        $this->notify($other, null, 'Milik orang lain');
        $own = $customer->notifications()->sole();
        $othersNotification = $other->notifications()->sole();
        Sanctum::actingAs($customer);

        $this->postJson("/api/v1/notifications/{$othersNotification->id}/read")->assertNotFound();
        $this->postJson("/api/v1/notifications/{$own->id}/read")->assertNoContent();

        $this->assertNotNull($own->fresh()->read_at);
        $this->assertNull($othersNotification->fresh()->read_at);
    }

    public function test_a_customer_marks_all_their_notifications_as_read(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();
        $this->notify($customer, null, 'Satu');
        $this->notify($customer, null, 'Dua');
        $this->notify($other, null, 'Orang lain');
        Sanctum::actingAs($customer);

        $this->postJson('/api/v1/notifications/read-all')->assertNoContent();

        $this->assertSame(0, $customer->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    private function notify(Customer $customer, ?Booking $booking, string $title): void
    {
        $customer->notify(new BookingCustomerUpdate(
            $booking ?? Booking::factory()->for($customer)->create(),
            $title,
            'Status pesanan berubah.',
            $title,
            'database',
        ));
    }
}
