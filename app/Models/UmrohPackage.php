<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Models\Concerns\HasSeatInventory;
use Database\Factories\UmrohPackageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class UmrohPackage extends Model
{
    /** @use HasFactory<UmrohPackageFactory> */
    use HasFactory;

    use HasSeatInventory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'name',
        'duration_days',
        'departure_date',
        'return_date',
        'airline_id',
        'pnr',
        'departure_airport_code',
        'route',
        'hotel_makkah',
        'hotel_makkah_stars',
        'hotel_madinah',
        'hotel_madinah_stars',
        'total_seats',
        'price_quad',
        'price_triple',
        'price_double',
        'includes',
        'excludes',
        'down_payment',
        'payment_deadline',
        'status',
        'notes',
        'import_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'departure_date' => 'date',
            'return_date' => 'date',
            'payment_deadline' => 'date',
            'duration_days' => 'integer',
            'total_seats' => 'integer',
            'booked_seats' => 'integer',
            'price_quad' => 'integer',
            'price_triple' => 'integer',
            'price_double' => 'integer',
            'down_payment' => 'integer',
        ];
    }

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function bookings(): MorphMany
    {
        return $this->morphMany(Booking::class, 'bookable');
    }
}
