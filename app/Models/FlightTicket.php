<?php

namespace App\Models;

use App\Enums\CabinClass;
use App\Enums\PassengerType;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Models\Concerns\HasSeatInventory;
use Database\Factories\FlightTicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A block of group seats held under one airline PNR.
 */
class FlightTicket extends Model
{
    /** @use HasFactory<FlightTicketFactory> */
    use HasFactory;

    use HasSeatInventory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'pnr',
        'airline_id',
        'trip_type',
        'origin_code',
        'destination_code',
        'departure_date',
        'departure_flight_number',
        'departure_time',
        'arrival_time',
        'transit',
        'return_date',
        'return_flight_number',
        'return_departure_time',
        'return_arrival_time',
        'cabin_class',
        'baggage_kg',
        'total_seats',
        'price_adult',
        'price_child',
        'price_infant',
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
            'trip_type' => TripType::class,
            'cabin_class' => CabinClass::class,
            'status' => TicketStatus::class,
            'departure_date' => 'date',
            'return_date' => 'date',
            'payment_deadline' => 'date',
            'total_seats' => 'integer',
            'booked_seats' => 'integer',
            'price_adult' => 'integer',
            'price_child' => 'integer',
            'price_infant' => 'integer',
        ];
    }

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function originAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'origin_code', 'code');
    }

    public function destinationAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'destination_code', 'code');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    public function bookings(): MorphMany
    {
        return $this->morphMany(Booking::class, 'bookable');
    }

    /**
     * Price per passenger of the given type, or null when that type cannot be booked.
     * A blank child price means children pay the adult price; a blank infant price means
     * infants are not sold online.
     */
    public function priceFor(PassengerType $type): ?int
    {
        return match ($type) {
            PassengerType::Adult => $this->price_adult,
            PassengerType::Child => $this->price_child ?? $this->price_adult,
            PassengerType::Infant => $this->price_infant,
        };
    }

    public function routeLabel(): string
    {
        return "{$this->origin_code} → {$this->destination_code}";
    }
}
