<?php

namespace Tests\Feature;

use App\Actions\Bookings\ApproveBookingPayment;
use App\Actions\Bookings\CancelBooking;
use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\Invoice;
use App\Models\PaymentProof;
use App\Models\UmrohPackage;
use App\Models\User;
use App\Notifications\BookingCustomerUpdate;
use App\Notifications\BookingPaidInvoice;
use Filament\Actions\Testing\TestAction;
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
        $this->travelTo('2026-12-05 12:00:00');

        $admin = User::factory()->admin()->create();
        $customer = Customer::factory()->create(['email' => 'jamaah@example.com']);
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
        $first = Booking::factory()->for($customer)->for($ticket, 'bookable')->create(['contact_email' => null]);
        $second = Booking::factory()->create(['contact_email' => 'tamu@example.com']);

        app(ApproveBookingPayment::class)->handle($first, $admin);
        app(ApproveBookingPayment::class)->handle($second, $admin);

        $this->assertSame('INV-20261205-0001', $first->fresh()->invoice_number);
        $this->assertSame('INV-20261205-0002', $second->fresh()->invoice_number);

        Notification::assertSentTo($customer, BookingPaidInvoice::class, function (BookingPaidInvoice $notification) use ($customer, $first): bool {
            $mail = $notification->toMail($customer);
            $body = $mail->render()->toHtml();

            return str_contains($mail->subject, $first->fresh()->invoice_number)
                && str_contains($body, $first->fresh()->invoice_number)
                && str_contains($body, 'ABC123')
                && str_contains($body, 'Jam berangkat')
                && str_contains($body, 'Perkiraan tiba')
                && str_contains($body, 'Transit')
                && str_contains($body, '17:20')
                && str_contains($body, '22:55')
                && str_contains($body, 'JED')
                && str_contains($body, '06:45');
        });
        Notification::assertSentTo($customer, BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels): bool => $channels === ['database']);

        Notification::assertSentOnDemand(BookingPaidInvoice::class, function (BookingPaidInvoice $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            return $channels === ['mail'] && $notifiable->routes['mail'] === 'tamu@example.com';
        });
    }

    public function test_an_admin_can_create_a_standalone_invoice_with_multiple_items(): void
    {
        $this->travelTo('2026-12-05 12:00:00');
        $this->actingAs(User::factory()->admin()->create(), 'admin');
        Invoice::factory()->create([
            'invoice_number' => 'INV-20261205-0001',
        ]);

        Livewire::test(CreateInvoice::class)
            ->fillForm([
                'billing_name' => 'PT Contoh Travel',
                'billing_email' => 'finance@example.com',
                'billing_phone' => '081234567890',
                'items' => [
                    ['description' => 'Tiket pesawat', 'quantity' => 2, 'unit_price' => 1_500_000],
                    ['description' => 'Hotel', 'quantity' => 1, 'unit_price' => 500_000],
                ],
                'notes' => 'Pembayaran dilakukan melalui transfer.',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.resources.invoices.index'));

        $invoice = Invoice::query()->where('billing_name', 'PT Contoh Travel')->firstOrFail();

        $this->assertNull($invoice->booking_id);
        $this->assertSame(3_500_000, $invoice->totalAmount());
        $this->assertCount(2, $invoice->details()['items']);
        $this->assertSame('INV-20261205-0002', $invoice->invoice_number);

        $this->actingAs(User::factory()->admin()->create(), 'admin')
            ->get(route('admin.invoices.show', ['invoice' => $invoice->invoice_number]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('booking', null)
                ->where('invoice.billing_name', 'PT Contoh Travel')
                ->where('invoice.amount', 3_500_000)
                ->has('invoice.items', 2));
        $this->get("/admin/invoices/{$invoice->getKey()}/preview")->assertNotFound();
    }

    public function test_an_admin_can_edit_invoice_details_without_changing_the_booking_or_invoice_number(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create(['email' => 'jamaah@example.com']);
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->for($customer)->paid()->create([
            'invoice_number' => 'INV-202612-0010',
            'contact_name' => 'Nama di booking',
            'contact_phone' => '0811111111',
            'contact_email' => 'jamaah@example.com',
            'total_price' => 1_000_000,
            'unique_code' => 500,
        ]);
        $invoice = Invoice::query()->whereBelongsTo($booking)->firstOrFail();

        $this->actingAs($admin, 'admin');
        Livewire::test(EditInvoice::class, ['record' => $invoice->getKey()])
            ->fillForm([
                'billing_name' => 'Nama invoice',
                'billing_phone' => '0822222222',
                'billing_email' => 'tagihan@example.com',
                'items' => [[
                    'description' => 'Tiket pesawat pulang pergi',
                    'quantity' => 1,
                    'unit_price' => 1_500_000,
                ]],
                'notes' => 'Sudah dikoreksi',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Invoice diperbarui');

        $updated = $booking->fresh();
        $this->assertSame('INV-202612-0010', $updated->invoice_number);
        $this->assertSame('Nama di booking', $updated->contact_name);
        $this->assertSame(1_000_500, $updated->amountDue());
        $this->assertSame('Nama invoice', $updated->invoiceDetails()['billing_name']);
        $this->assertSame(1_500_500, $updated->invoiceDetails()['amount']);
        $this->assertSame('Sudah dikoreksi', $updated->invoiceDetails()['notes']);

        Notification::assertSentTo($customer, BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels): bool => $channels === ['database'] && str_contains($notification->message, 'INV-202612-0010'));
        Notification::assertSentOnDemand(BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels, AnonymousNotifiable $notifiable): bool => $channels === ['mail'] && $notifiable->routes['mail'] === 'tagihan@example.com' && str_contains($notification->message, 'INV-202612-0010'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.invoices.show', ['invoice' => $invoice->invoice_number]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('invoice.number', 'INV-202612-0010')
                ->where('invoice.billing_name', 'Nama invoice')
                ->where('invoice.amount', 1_500_500)
                ->where('invoice.notes', 'Sudah dikoreksi'));
    }

    public function test_standalone_invoice_creation_requires_billing_name_and_an_item(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'admin');

        Livewire::test(CreateInvoice::class)
            ->fillForm([
                'billing_name' => '',
                'items' => [[
                    'description' => '',
                    'quantity' => 0,
                    'unit_price' => 0,
                ]],
            ])
            ->call('create')
            ->assertHasFormErrors([
                'billing_name' => 'required',
                'items.0.description' => 'required',
                'items.0.quantity' => 'min',
            ]);
    }

    public function test_an_issued_invoice_number_cannot_be_changed(): void
    {
        $invoice = Invoice::factory()->create(['invoice_number' => 'INV-202612-0099']);

        $this->expectException(\LogicException::class);
        $invoice->update(['invoice_number' => 'INV-202612-0100']);
    }

    public function test_a_booking_invoice_number_cannot_be_changed_after_issuance(): void
    {
        $booking = Booking::factory()->paid()->create(['invoice_number' => 'INV-202612-0099']);

        $this->expectException(\LogicException::class);
        $booking->update(['invoice_number' => 'INV-202612-0100']);
    }

    public function test_voiding_an_invoice_preserves_the_booking_and_blocks_customer_access(): void
    {
        Notification::fake();
        $customer = Customer::factory()->create();
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->for($customer)->paid()->create(['invoice_number' => 'INV-202612-0020']);
        $invoice = Invoice::query()->whereBelongsTo($booking)->firstOrFail();

        $this->actingAs($admin, 'admin');
        Livewire::test(ListInvoices::class)
            ->callAction(TestAction::make('voidInvoice')->table($invoice))
            ->assertNotified('Invoice di-void');

        Notification::assertSentTo($customer, BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels): bool => $channels === ['database'] && str_contains($notification->message, 'dibatalkan'));
        Notification::assertSentOnDemand(BookingCustomerUpdate::class, fn (BookingCustomerUpdate $notification, array $channels, AnonymousNotifiable $notifiable): bool => $channels === ['mail'] && $notifiable->routes['mail'] === $invoice->billing_email && str_contains($notification->message, 'dibatalkan'));

        $voided = $booking->fresh();
        $this->assertSame(BookingStatus::Paid, $voided->status);
        $this->assertSame('INV-202612-0020', $voided->invoice_number);
        $this->assertNotNull($voided->invoice_voided_at);

        $this->actingAs($customer, 'web')
            ->get(route('bookings.invoice', $booking))
            ->assertNotFound();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.invoices.show', ['invoice' => $invoice->invoice_number]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Invoice')
                ->where('isVoided', true)
                ->where('invoice.number', 'INV-202612-0020'));

        $this->actingAs($admin, 'admin')
            ->get(route('filament.admin.resources.invoices.edit', ['record' => $invoice->getKey()]))
            ->assertForbidden();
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
            ->get(route('admin.invoices.show', ['invoice' => $paid->invoice->invoice_number]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookings/Invoice')
                ->where('booking.pnr', 'ABC123')
                ->where('backUrl', route('filament.admin.resources.invoices.index'))
                ->where('downloadUrl', route('admin.invoices.download', ['invoice' => $paid->invoice->invoice_number])));
    }

    public function test_invoices_have_a_dedicated_admin_page_and_no_edit_or_delete_actions_in_bookings(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = FlightTicket::factory()->create(['pnr' => 'ABC123']);
        $paidBooking = Booking::factory()->for($ticket, 'bookable')->paid()->create();
        $unpaidBooking = Booking::factory()->create();

        $this->actingAs($admin, 'admin');
        $this->get(route('filament.admin.resources.invoices.index'))
            ->assertOk()
            ->assertSee('Invoice')
            ->assertSee($paidBooking->invoice_number)
            ->assertDontSee($unpaidBooking->code);

        Livewire::test(ListBookings::class)
            ->assertActionDoesNotExist(TestAction::make('editInvoice')->table())
            ->assertActionDoesNotExist(TestAction::make('voidInvoice')->table());

        Livewire::test(ViewBooking::class, ['record' => $paidBooking->getRouteKey()])
            ->assertActionDoesNotExist('editInvoice')
            ->assertActionDoesNotExist('voidInvoice');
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
            ->get(route('admin.invoices.download', ['invoice' => $booking->invoice->invoice_number]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=INV-202612-0001.pdf');
    }

    public function test_an_admin_can_download_a_standalone_invoice_pdf(): void
    {
        $admin = User::factory()->admin()->create();
        $invoice = Invoice::factory()->create([
            'items' => [
                ['description' => 'Konsultasi perjalanan', 'quantity' => 2, 'unit_price' => 750_000],
                ['description' => 'Pengurusan dokumen', 'quantity' => 1, 'unit_price' => 250_000],
            ],
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.invoices.download', ['invoice' => $invoice->invoice_number]));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', "attachment; filename={$invoice->invoice_number}.pdf");
        $this->assertStringStartsWith('%PDF-', $response->getContent());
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
