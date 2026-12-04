<?php

namespace Tests\Feature;

use App\Actions\Bookings\ApproveBookingPayment;
use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\PaymentProof;
use App\Models\UmrohPackage;
use App\Models\User;
use App\Notifications\BookingCustomerUpdate;
use App\Notifications\BookingPaidInvoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Tests\TestCase;

class BookingPaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_mark_a_booking_as_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $proof = PaymentProof::factory()->create();
        $booking = $proof->booking;

        $this->actingAs($admin, 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->callAction('approvePayment')
            ->assertNotified('Booking ditandai lunas');

        $booking->refresh();
        $this->assertSame(BookingStatus::Paid, $booking->status);
        $this->assertNotNull($booking->paid_at);
        $this->assertTrue($booking->verifier->is($admin));
        $this->assertSame(PaymentProofStatus::Approved, $proof->fresh()->status);
    }

    public function test_the_admin_booking_page_shows_payment_amounts_pnr_and_flight_schedule(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $ticket = FlightTicket::factory()->roundTrip()->create([
            'pnr' => 'ABC123',
            'departure_flight_number' => 'GA 144',
            'departure_time' => '17:20:00',
            'arrival_time' => '22:55:00',
            'transit' => 'JED',
            'return_flight_number' => 'GA 145',
            'return_departure_time' => '01:30:00',
            'return_arrival_time' => '06:45:00',
        ]);
        $booking = Booking::factory()->for($ticket, 'bookable')->create(['total_price' => 14_500_000, 'unique_code' => 123]);

        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->assertSee('Rp14.500.000')
            ->assertSee('Rp123')
            ->assertSee('Rp14.500.123')
            ->assertSee('ABC123')
            ->assertSee('GA 144')
            ->assertSee('17:20')
            ->assertSee('22:55')
            ->assertSee('JED')
            ->assertSee('GA 145')
            ->assertSee('01:30')
            ->assertSee('06:45');
    }

    public function test_rejecting_a_receipt_reopens_the_booking_for_payment(): void
    {
        $this->freezeSecond();
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $booking = Booking::factory()->for($customer)->waitingVerification()->create([
            'contact_email' => 'jamaah@example.com',
        ]);
        $proof = PaymentProof::factory()->for($booking)->create();
        $booking = $proof->booking;

        $this->actingAs($admin, 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->callAction('rejectPayment', data: ['reason' => 'Nominal tidak sesuai'])
            ->assertHasNoFormErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::PendingPayment, $booking->status);
        $this->assertTrue($booking->expires_at->equalTo(now()->addHours(3)));
        $this->assertSame(PaymentProofStatus::Rejected, $proof->fresh()->status);
        $this->assertSame('Nominal tidak sesuai', $proof->fresh()->rejection_reason);
        Notification::assertSentTo($customer, BookingCustomerUpdate::class, function (BookingCustomerUpdate $notification, array $channels): bool {
            return $channels === ['database']
                && str_contains($notification->message, 'Nominal tidak sesuai');
        });
        Notification::assertSentOnDemand(BookingCustomerUpdate::class, function (BookingCustomerUpdate $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            return $channels === ['mail']
                && $notifiable->routes['mail'] === 'jamaah@example.com'
                && str_contains($notification->message, 'Nominal tidak sesuai');
        });
    }

    public function test_a_rejection_needs_a_reason(): void
    {
        $proof = PaymentProof::factory()->create();

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        Livewire::test(ViewBooking::class, ['record' => $proof->booking->getRouteKey()])
            ->callAction('rejectPayment', data: ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        $this->assertSame(BookingStatus::WaitingVerification, $proof->booking->fresh()->status);
    }

    public function test_cancelling_returns_the_seats_once(): void
    {
        $ticket = FlightTicket::factory()->create(['total_seats' => 40]);
        $ticket->forceFill(['booked_seats' => 10])->save();
        $booking = Booking::factory()->for($ticket, 'bookable')->create(['adult_count' => 2, 'child_count' => 1, 'infant_count' => 1]);

        app(CancelBooking::class)->handle($booking);
        app(CancelBooking::class)->handle($booking);

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame(7, $ticket->fresh()->booked_seats);
    }

    public function test_admin_cancellation_sends_an_in_app_and_email_notification_to_the_customer(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create();
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->for($customer)->create([
            'contact_email' => 'jamaah@example.com',
        ]);

        $this->actingAs($admin, 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->callAction('cancelBooking')
            ->assertNotified('Booking dibatalkan');

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        Notification::assertSentTo($customer, BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels): bool => $channels === ['database']);
        Notification::assertSentOnDemand(BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels, AnonymousNotifiable $notifiable): bool => $channels === ['mail'] && $notifiable->routes['mail'] === 'jamaah@example.com');
    }

    public function test_a_paid_booking_cannot_be_approved_again(): void
    {
        $booking = Booking::factory()->create(['status' => BookingStatus::Paid]);

        $this->actingAs(User::factory()->admin()->create(), 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->assertActionHidden('approvePayment')
            ->assertActionHidden('rejectPayment');
    }

    public function test_approving_payment_generates_sequential_invoice_number_and_emails_customer(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['email' => 'jamaah@example.com']);
        $ticket = FlightTicket::factory()->create(['pnr' => 'ABC123']);
        $first = Booking::factory()->for($customer)->for($ticket, 'bookable')->create(['contact_email' => null]);
        $second = Booking::factory()->create(['contact_email' => 'tamu@example.com']);

        app(ApproveBookingPayment::class)->handle($first, $admin);
        app(ApproveBookingPayment::class)->handle($second, $admin);

        $prefix = 'INV-'.now()->format('Ym').'-';
        $this->assertSame("{$prefix}0001", $first->fresh()->invoice_number);
        $this->assertSame("{$prefix}0002", $second->fresh()->invoice_number);

        Notification::assertSentTo($customer, BookingPaidInvoice::class, function (BookingPaidInvoice $notification) use ($customer, $first): bool {
            $mail = $notification->toMail($customer);

            return str_contains($mail->subject, $first->fresh()->invoice_number)
                && str_contains($mail->render()->toHtml(), $first->fresh()->invoice_number)
                && str_contains($mail->render()->toHtml(), 'ABC123');
        });
        Notification::assertSentTo($customer, BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels): bool => $channels === ['database']);

        Notification::assertSentOnDemand(BookingPaidInvoice::class, function (BookingPaidInvoice $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            return $channels === ['mail'] && $notifiable->routes['mail'] === 'tamu@example.com';
        });
    }

    public function test_an_admin_can_edit_the_invoice_number_of_a_paid_booking(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create();
        $existing = Booking::factory()->paid()->create(['invoice_number' => 'INV-CUSTOM-001']);
        $booking = Booking::factory()->for($customer)->paid()->create([
            'invoice_number' => 'INV-202612-0001',
            'contact_email' => null,
        ]);

        $this->actingAs($admin, 'admin');
        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->callAction('editInvoiceNumber', data: ['invoice_number' => $existing->invoice_number])
            ->assertHasFormErrors(['invoice_number' => 'unique']);

        Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
            ->callAction('editInvoiceNumber', data: ['invoice_number' => 'INV-202612-0099'])
            ->assertHasNoFormErrors()
            ->assertNotified('Nomor invoice diperbarui');

        $this->assertSame('INV-202612-0099', $booking->fresh()->invoice_number);
        Notification::assertSentTo($customer, BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels): bool => $channels === ['database'] && str_contains($notification->message, 'INV-202612-0099'));
        Notification::assertSentOnDemand(BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels, AnonymousNotifiable $notifiable): bool => $channels === ['mail'] && $notifiable->routes['mail'] === $customer->email && str_contains($notification->message, 'INV-202612-0099'));
    }

    public function test_admins_can_view_paid_invoices_and_customers_only_see_their_own(): void
    {
        $customer = Customer::factory()->create();
        $other = Customer::factory()->create();
        $admin = User::factory()->admin()->create();
        $ticket = FlightTicket::factory()->create(['pnr' => 'ABC123']);
        $paid = Booking::factory()->for($customer)->for($ticket, 'bookable')->paid()->create(['invoice_number' => 'INV-202612-0001']);
        $unpaid = Booking::factory()->for($customer)->create();

        $this->actingAs($customer)
            ->get("/booking-saya/{$paid->code}/invoice")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Invoice')
                ->where('booking.invoice_number', 'INV-202612-0001')
                ->where('booking.pnr', 'ABC123')
                ->where('downloadUrl', route('bookings.invoice.download', $paid)));

        $this->actingAs($customer)->get("/booking-saya/{$unpaid->code}/invoice")->assertNotFound();
        $this->actingAs($other)->get("/booking-saya/{$paid->code}/invoice")->assertNotFound();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.invoices.show', $paid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Invoice')
                ->where('booking.pnr', 'ABC123')
                ->where('backUrl', route('filament.admin.resources.bookings.index'))
                ->where('downloadUrl', route('admin.invoices.download', $paid)));
    }

    public function test_the_admin_invoice_tab_lists_paid_bookings_with_a_view_action(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = FlightTicket::factory()->create(['pnr' => 'ABC123']);
        $paidBooking = Booking::factory()->for($ticket, 'bookable')->paid()->create();
        $unpaidBooking = Booking::factory()->create();

        $this->actingAs($admin, 'admin');
        Livewire::test(ListBookings::class)
            ->set('activeTab', 'invoices')
            ->assertSee($paidBooking->code)
            ->assertSee('Kode PNR')
            ->assertSee('ABC123')
            ->assertDontSee($unpaidBooking->code)
            ->assertSee('Lihat invoice')
            ->assertDontSee('Unduh PDF')
            ->assertDontSee('Unduh invoice PDF')
            ->assertSeeHtml('booking-table-pinned-code')
            ->assertDontSeeHtml('booking-table-pinned-pnr');
    }

    public function test_the_admin_can_search_bookings_by_flight_or_package_pnr(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        $flightBooking = Booking::factory()
            ->for(FlightTicket::factory()->create(['pnr' => 'FLIGHT7']), 'bookable')
            ->create();
        $packageBooking = Booking::factory()
            ->for(UmrohPackage::factory()->create(['pnr' => 'PACKAGE8']), 'bookable')
            ->create();

        $table = Livewire::test(ListBookings::class)
            ->set('tableSearch', 'FLIGHT7')
            ->assertSee($flightBooking->code)
            ->assertDontSee($packageBooking->code);

        $table
            ->set('tableSearch', 'PACKAGE8')
            ->assertSee($packageBooking->code)
            ->assertDontSee($flightBooking->code);
    }

    public function test_customers_and_admins_can_download_a_paid_invoice_pdf_from_its_detail_page(): void
    {
        $customer = Customer::factory()->create();
        $admin = User::factory()->admin()->create();
        $ticket = FlightTicket::factory()->create(['pnr' => 'ABC123']);
        $booking = Booking::factory()->for($customer)->for($ticket, 'bookable')->paid()->create([
            'invoice_number' => 'INV-202612-0001',
        ]);

        $customerPdf = $this->actingAs($customer, 'web')
            ->get(route('bookings.invoice.download', $booking->code));

        $customerPdf
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=INV-202612-0001.pdf');
        $this->assertStringStartsWith('%PDF-', $customerPdf->getContent());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.invoices.download', $booking))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=INV-202612-0001.pdf');
    }

    public function test_invoice_pdf_is_not_available_for_unpaid_or_other_customers_bookings(): void
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();
        $unpaid = Booking::factory()->for($customer)->create();
        $paid = Booking::factory()->for($customer)->paid()->create();

        $this->actingAs($customer)
            ->get(route('bookings.invoice.download', $unpaid->code))
            ->assertNotFound();

        $this->actingAs($otherCustomer)
            ->get(route('bookings.invoice.download', $paid->code))
            ->assertNotFound();
    }
}
