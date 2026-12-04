<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Enums\RoomType;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'user_id',
        'bookable_type',
        'bookable_id',
        'contact_name',
        'contact_phone',
        'contact_email',
        'adult_count',
        'child_count',
        'infant_count',
        'room_type',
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
            'room_type' => RoomType::class,
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'adult_count' => 'integer',
            'child_count' => 'integer',
            'infant_count' => 'integer',
            'total_price' => 'integer',
            'unique_code' => 'integer',
        ];
    }

    public static function generateCode(): string
    {
        do {
            $code = 'EWF-'.Str::upper(Str::random(6));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public function bookable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
     * A short human name for what was booked, e.g. "Saudia CGK → JED" or the package name.
     */
    public function productLabel(): string
    {
        return match (true) {
            $this->bookable instanceof FlightTicket => "{$this->bookable->airline->name} {$this->bookable->routeLabel()}",
            $this->bookable instanceof UmrohPackage => $this->bookable->name,
            default => '(produk dihapus)',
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
     * The exact amount the customer must transfer, including the unique matching code.
     */
    public function amountDue(): int
    {
        return $this->total_price + $this->unique_code;
    }
}
