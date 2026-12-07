<?php

namespace App\Actions\Bookings;

use App\Actions\Catalog\CatalogListing;
use App\Enums\BookingStatus;
use App\Enums\PassengerType;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\CatalogProduct;
use App\Models\Customer;
use App\Models\FlightTicket;
use App\Models\User;
use App\Notifications\BookingReceived;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/**
 * A customer books seats on a flight ticket (seats are held) or a Tiket Group, Paket LA or Visa product: the seats are held
 * until the payment window closes, and the booking waits for a bank transfer.
 */
class CreateBooking
{
    public const int PAYMENT_WINDOW_HOURS = 1;

    public function __construct(private BookingCustomerNotifier $customerNotifier, private CatalogListing $catalogListing) {}

    /**
     * @param  array{contact_name: string, contact_phone: string, contact_email?: string|null, notes?: string|null}  $contact
     * @param  list<array{type: string, title: string, first_name: string, last_name?: string|null, birth_date?: string|null, nationality?: string|null, passport_number?: string|null, passport_expiry?: string|null}>  $passengers
     */
    public function handle(Customer $customer, FlightTicket|CatalogProduct $product, array $contact, array $passengers): Booking
    {
        $booking = DB::transaction(function () use ($customer, $product, $contact, $passengers): Booking {
            $product = $product->newQuery()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();

            $counts = collect(PassengerType::cases())
                ->mapWithKeys(fn (PassengerType $type): array => [
                    $type->value => collect($passengers)->where('type', $type->value)->count(),
                ]);
            $seatCount = $counts[PassengerType::Adult->value] + $counts[PassengerType::Child->value];

            if ($product instanceof CatalogProduct) {
                $this->ensureCatalogProductIsBookable($product, count($passengers));
            } else {
                $this->holdSeats($product, $seatCount);
            }

            $booking = Booking::create([
                'code' => Booking::generateCode(),
                'customer_id' => $customer->id,
                'bookable_type' => $product->getMorphClass(),
                'bookable_id' => $product->getKey(),
                'contact_name' => $contact['contact_name'],
                'contact_phone' => $contact['contact_phone'],
                'contact_email' => $contact['contact_email'] ?? null,
                'adult_count' => $counts[PassengerType::Adult->value],
                'child_count' => $counts[PassengerType::Child->value],
                'infant_count' => $counts[PassengerType::Infant->value],
                'total_price' => $this->totalPrice($product, $passengers),
                'unique_code' => random_int(1, 999),
                'status' => BookingStatus::PendingPayment,
                'expires_at' => $this->paymentDeadline($product),
                'notes' => $contact['notes'] ?? null,
            ]);

            $booking->passengers()->createMany(array_map(fn (array $passenger): array => [
                'type' => $passenger['type'],
                'title' => $passenger['title'],
                'first_name' => $passenger['first_name'],
                'last_name' => $passenger['last_name'] ?? null,
                'birth_date' => $passenger['birth_date'] ?? null,
                'nationality' => $passenger['nationality'] ?? 'Indonesia',
                'passport_number' => $passenger['passport_number'] ?? null,
                'passport_expiry' => $passenger['passport_expiry'] ?? null,
            ], $passengers));

            return $booking;
        });

        $this->notifyAdmins($booking);
        $this->notifyCustomer($booking);

        return $booking;
    }

    /**
     * Email every admin about the new booking. A mail outage must not undo a booking
     * that is already saved, so a failure is only reported.
     */
    private function notifyAdmins(Booking $booking): void
    {
        $admins = User::query()->whereIn('role', [UserRole::Admin, UserRole::SuperAdmin])->get();

        rescue(fn () => Notification::send($admins, new BookingReceived($booking)));
    }

    private function notifyCustomer(Booking $booking): void
    {
        $amountDue = Number::currency($booking->amountDue(), in: 'IDR', locale: 'id', precision: 0);
        $paymentDeadline = $booking->expires_at->format('d/m/Y H:i').' WIB';

        $this->customerNotifier->notify(
            $booking,
            'Menunggu pembayaran',
            "Pesanan {$booking->code} telah kami terima dan menunggu pembayaran. Silakan segera transfer {$amountDue} sebelum {$paymentDeadline}. Seat ditahan sampai batas bayar. Setelah transfer, unggah bukti pembayaran melalui detail pesanan.",
            "Segera lakukan pembayaran untuk pesanan {$booking->code}",
        );
    }

    /**
     * @param  list<array{type: string}>  $passengers
     */
    private function totalPrice(FlightTicket|CatalogProduct $product, array $passengers): int
    {
        if ($product instanceof CatalogProduct) {
            return $this->catalogListing->pricePerPax($product, count($passengers)) * count($passengers);
        }

        return collect($passengers)->sum(function (array $passenger) use ($product): int {
            $type = PassengerType::from($passenger['type']);
            $price = $product->priceFor($type);

            if ($price === null) {
                throw ValidationException::withMessages(['passengers' => "Penumpang {$type->getLabel()} tidak bisa dipesan online untuk tiket ini."]);
            }

            return $price;
        });
    }

    private function ensureCatalogProductIsBookable(CatalogProduct $product, int $pax): void
    {
        if (! $product->is_active) {
            throw ValidationException::withMessages(['passengers' => 'Maaf, produk ini sudah tidak bisa dipesan.']);
        }

        if ($pax < $product->min_pax) {
            throw ValidationException::withMessages(['passengers' => "Minimal {$product->min_pax} pax untuk produk ini."]);
        }
    }

    private function holdSeats(FlightTicket $product, int $seatCount): void
    {
        if (! $product->isBookable()) {
            throw ValidationException::withMessages(['passengers' => 'Maaf, produk ini sudah tidak bisa dipesan.']);
        }

        if ($seatCount > $product->availableSeats()) {
            throw ValidationException::withMessages(['passengers' => "Sisa seat tinggal {$product->availableSeats()}. Kurangi jumlah penumpang."]);
        }

        $product->forceFill(['booked_seats' => $product->booked_seats + $seatCount])->save();
    }

    /**
     * The payment window, cut short by the product's own payment deadline when it falls earlier.
     */
    private function paymentDeadline(FlightTicket|CatalogProduct $product): Carbon
    {
        $deadline = now()->addHours(self::PAYMENT_WINDOW_HOURS);

        if ($product instanceof CatalogProduct) {
            return $deadline;
        }
        $productDeadline = $product->payment_deadline?->copy()->endOfDay();

        if ($productDeadline !== null && $productDeadline->isFuture() && $productDeadline->isBefore($deadline)) {
            return $productDeadline;
        }

        return $deadline;
    }
}
