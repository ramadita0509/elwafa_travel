<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Http\Resources\FlightTicketResource;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use LogicException;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'invoice_number',
        'invoice_data',
        'invoice_voided_at',
        'customer_id',
        'bookable_type',
        'bookable_id',
        'contact_name',
        'contact_phone',
        'contact_email',
        'adult_count',
        'child_count',
        'infant_count',
        'total_price',
        'unique_code',
        'status',
        'expires_at',
        'paid_at',
        'verified_by',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'invoice_data' => 'array',
            'invoice_voided_at' => 'datetime',
            'adult_count' => 'integer',
            'child_count' => 'integer',
            'infant_count' => 'integer',
            'total_price' => 'integer',
            'unique_code' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Booking $booking): void {
            if ($booking->getOriginal('invoice_number') !== null && $booking->isDirty('invoice_number')) {
                throw new LogicException('Nomor invoice tidak dapat diubah setelah diterbitkan.');
            }
        });
    }

    public static function generateCode(): string
    {
        do {
            $code = 'EWF-'.Str::upper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * Generate a sequential daily invoice number such as INV-20261205-0001.
     */
    public static function generateInvoiceNumber(?CarbonInterface $date = null): string
    {
        return Invoice::generateInvoiceNumber($date);
    }

    public function bookable(): MorphTo
    {
        return $this->morphTo();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class);
    }

    public function paymentProofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
    }

    public function pendingPaymentProof(): HasOne
    {
        return $this->hasOne(PaymentProof::class)
            ->where('status', PaymentProofStatus::Pending)
            ->latestOfMany();
    }

    /**
     * Eager loads for the booked product: flight tickets need their airline, catalog products nothing more.
     *
     * @return array<string, \Closure(MorphTo): MorphTo>
     */
    public static function productRelations(string $path = 'bookable'): array
    {
        return [$path => fn (MorphTo $morphTo): MorphTo => $morphTo->morphWith([FlightTicket::class => ['airline', 'originAirport', 'destinationAirport']])];
    }

    /**
     * A short human name for what was booked, e.g. "Saudia CGK → JED".
     */
    public function productLabel(): string
    {
        return match (true) {
            $this->bookable instanceof FlightTicket => ($this->bookable->isGroupTicket() ? 'Tiket Group · ' : '')."{$this->bookable->airline->name} {$this->bookable->routeLabel()}",
            $this->bookable instanceof CatalogProduct => "{$this->bookable->type->getLabel()} · {$this->bookable->title}",
            default => '(produk dihapus)',
        };
    }

    /**
     * Summary of the booked product for API responses, or null if the product was removed.
     *
     * @return array{type: string, id: int, title: string, subtitle: string, departure_date: string, departure_flight_number?: string, departure_time?: string, arrival_time?: string, transit?: string|null, return_date?: string|null, return_flight_number?: string|null, return_departure_time?: string|null, return_arrival_time?: string|null}|null
     */
    public function productSummary(): ?array
    {
        $product = $this->bookable;

        return match (true) {
            $product instanceof FlightTicket => [
                'type' => 'flight_ticket',
                'id' => $product->id,
                'title' => "{$product->airline->name} · {$product->routeLabel()}",
                'subtitle' => "{$product->departure_flight_number} · {$product->trip_type->getLabel()}",
                'departure_date' => $product->departure_date->toDateString(),
                'departure_flight_number' => $product->departure_flight_number,
                'departure_time' => substr($product->departure_time, 0, 5),
                'arrival_time' => substr($product->arrival_time, 0, 5),
                'transit' => $product->transit,
                'return_date' => $product->return_date?->toDateString(),
                'return_flight_number' => $product->return_flight_number,
                'return_departure_time' => $product->return_departure_time === null ? null : substr($product->return_departure_time, 0, 5),
                'return_arrival_time' => $product->return_arrival_time === null ? null : substr($product->return_arrival_time, 0, 5),
                'sold_out' => $product->availableSeats() === 0,
                'ticket' => (new FlightTicketResource($product))->resolve(),
            ],
            $product instanceof CatalogProduct => [
                'type' => 'catalog_product',
                'catalog_type' => $product->type->value,
                'id' => $product->id,
                'slug' => $product->slug,
                'title' => $product->title,
                'subtitle' => $product->type->getLabel().($product->subtitle ? " · {$product->subtitle}" : ''),
                'departure_date' => null,
                'sold_out' => ! $product->is_active,
            ],
            default => null,
        };
    }

    /**
     * Whether the customer can still upload a transfer receipt for this booking.
     */
    public function acceptsPaymentProof(): bool
    {
        return $this->status === BookingStatus::PendingPayment
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * Number of seats this booking occupies. Infants sit on a lap and take no seat.
     */
    public function seatCount(): int
    {
        return $this->adult_count + $this->child_count;
    }

    /**
     * The airline PNR the customer checks in with. It is handed over only once the booking
     * is paid, and only when the admin has filled it in for the ticket or package.
     */
    public function pnrForCustomer(): ?string
    {
        if ($this->status !== BookingStatus::Paid) {
            return null;
        }

        return filled($this->bookable?->pnr) ? $this->bookable->pnr : null;
    }

    /**
     * The exact amount the customer must transfer, including the unique matching code.
     */
    public function amountDue(): int
    {
        return $this->total_price + $this->unique_code;
    }

    /**
     * The invoice values used by the customer-facing and admin invoice views.
     *
     * @return array{number: ?string, billing_name: string, billing_phone: ?string, billing_email: ?string, description: string, items: array<int, array{description: string, quantity: int, unit_price: int}>, amount: int, notes: ?string, issued_at: ?string}
     */
    public function invoiceDetails(): array
    {
        if ($this->invoice !== null) {
            return $this->invoice->details();
        }

        $data = $this->invoice_data ?? [];

        return [
            'number' => $this->invoice_number,
            'billing_name' => $data['billing_name'] ?? $this->contact_name,
            'billing_phone' => array_key_exists('billing_phone', $data) ? $data['billing_phone'] : $this->contact_phone,
            'billing_email' => array_key_exists('billing_email', $data) ? $data['billing_email'] : $this->contact_email,
            'description' => $data['description'] ?? $this->productLabel(),
            'items' => [[
                'description' => $data['description'] ?? $this->productLabel(),
                'quantity' => 1,
                'unit_price' => max(0, (int) ($data['amount'] ?? $this->amountDue()) - $this->unique_code),
            ]],
            'amount' => (int) ($data['amount'] ?? $this->amountDue()),
            'notes' => $data['notes'] ?? null,
            'issued_at' => $this->paid_at?->toIso8601String(),
        ];
    }

    /**
     * Capture the booking's current invoice values when the invoice is first issued.
     *
     * @return array{billing_name: string, billing_phone: ?string, billing_email: ?string, description: string, amount: int, notes: null}
     */
    public function initialInvoiceData(): array
    {
        return [
            'billing_name' => $this->contact_name,
            'billing_phone' => $this->contact_phone,
            'billing_email' => $this->contact_email,
            'description' => $this->productLabel(),
            'amount' => $this->amountDue(),
            'notes' => null,
        ];
    }
}
