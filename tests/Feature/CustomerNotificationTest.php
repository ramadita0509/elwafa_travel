<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Customer;
use App\Notifications\BookingCustomerUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_can_view_and_mark_only_their_own_notifications_as_read(): void
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->create();
        $otherBooking = Booking::factory()->for($otherCustomer)->create();
        $customer->notify(new BookingCustomerUpdate(
            $booking,
            'Pesanan diperbarui',
            'Status pesanan berubah.',
            'Pesanan diperbarui',
            'database',
        ));
        $otherCustomer->notify(new BookingCustomerUpdate(
            $otherBooking,
            'Pesanan diperbarui',
            'Status pesanan berubah.',
            'Pesanan diperbarui',
            'database',
        ));
        $notification = $customer->notifications()->sole();
        $otherNotification = $otherCustomer->notifications()->sole();

        $this->actingAs($customer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->where('notificationFeed.unreadCount', 1)
                ->has('notifications.data', 1)
                ->where('notifications.data.0.id', $notification->id)
                ->where('notifications.data.0.bookingCode', $booking->code)
                ->where('notifications.data.0.url', route('bookings.show', $booking)));

        $this->from(route('notifications.index'))
            ->post(route('notifications.read', $otherNotification->id))
            ->assertNotFound();

        $this->from(route('notifications.index'))
            ->post(route('notifications.read', $notification->id))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);

        $customer->notify(new BookingCustomerUpdate(
            $booking,
            'Pesanan diperbarui lagi',
            'Ada perubahan lain.',
            'Pesanan diperbarui',
            'database',
        ));
        $this->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertSame(0, $customer->unreadNotifications()->count());
    }

    public function test_notification_history_requires_authentication(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }
}
