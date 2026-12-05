<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'invoice_number',
        'booking_id',
        'billing_name',
        'billing_phone',
        'billing_email',
        'items',
        'notes',
        'issued_at',
        'voided_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'items' => 'array',
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice): void {
            if ($invoice->getOriginal('invoice_number') !== null && $invoice->isDirty('invoice_number')) {
                throw new LogicException('Nomor invoice tidak dapat diubah setelah diterbitkan.');
            }
        });
    }

    public static function generateInvoiceNumber(?CarbonInterface $date = null): string
    {
        $prefix = 'INV-'.($date ?? now())->format('Ymd').'-';
        $latest = static::query()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('invoice_number')
            ->value('invoice_number');
        $next = $latest === null ? 1 : (int) Str::afterLast($latest, '-') + 1;

        do {
            $number = $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $next++;
        } while (static::query()->where('invoice_number', $number)->exists());

        return $number;
    }

    public static function createForBooking(Booking $booking, array $data): self
    {
        $invoiceNumber = $booking->invoice_number ?? static::generateInvoiceNumber($booking->paid_at);
        $amount = (int) ($data['amount'] ?? $booking->amountDue());

        if ($booking->invoice_number === null) {
            $booking->update(['invoice_number' => $invoiceNumber]);
        }

        $invoice = $booking->invoice()->firstOrCreate([], [
            'invoice_number' => $invoiceNumber,
            'billing_name' => $data['billing_name'] ?? $booking->contact_name,
            'billing_phone' => $data['billing_phone'] ?? $booking->contact_phone,
            'billing_email' => $data['billing_email'] ?? $booking->contact_email,
            'items' => [[
                'description' => $data['description'] ?? $booking->productLabel(),
                'quantity' => 1,
                'unit_price' => max(0, $amount - $booking->unique_code),
            ]],
            'notes' => $data['notes'] ?? null,
            'issued_at' => $booking->paid_at ?? now(),
            'voided_at' => $booking->invoice_voided_at,
        ]);

        $invoice->syncBookingSnapshot();

        return $invoice;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * @return array<int, array{description: string, quantity: int, unit_price: int}>
     */
    public function displayItems(): array
    {
        $items = $this->items ?? [];
        $bookingDescription = $this->booking?->productLabel();

        return array_map(
            fn (array $item): array => [
                'description' => filled($item['description'] ?? null)
                    ? $item['description']
                    : ($bookingDescription ?? ''),
                'quantity' => (int) ($item['quantity'] ?? 0),
                'unit_price' => (int) ($item['unit_price'] ?? 0),
            ],
            $items,
        );
    }

    public function totalAmount(): int
    {
        $itemsTotal = collect($this->items ?? [])
            ->sum(fn (array $item): int => (int) ($item['quantity'] ?? 0) * (int) ($item['unit_price'] ?? 0));

        return $itemsTotal + ($this->booking?->unique_code ?? 0);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * @return array{number: string, billing_name: string, billing_phone: ?string, billing_email: ?string, description: string, items: array<int, array{description: string, quantity: int, unit_price: int}>, amount: int, notes: ?string, issued_at: ?string}
     */
    public function details(): array
    {
        $items = $this->displayItems();

        return [
            'number' => $this->invoice_number,
            'billing_name' => $this->billing_name,
            'billing_phone' => $this->billing_phone,
            'billing_email' => $this->billing_email,
            'description' => $items[0]['description'] ?? '',
            'items' => $items,
            'amount' => $this->totalAmount(),
            'notes' => $this->notes,
            'issued_at' => $this->issued_at?->toIso8601String(),
        ];
    }

    public function syncBookingSnapshot(): void
    {
        $booking = $this->booking;

        if ($booking === null) {
            return;
        }

        $details = $this->details();

        $booking->update([
            'invoice_number' => $this->invoice_number,
            'invoice_data' => [
                'billing_name' => $details['billing_name'],
                'billing_phone' => $details['billing_phone'],
                'billing_email' => $details['billing_email'],
                'description' => $details['description'],
                'amount' => $details['amount'],
                'notes' => $details['notes'],
            ],
            'invoice_voided_at' => $this->voided_at,
        ]);
    }
}
