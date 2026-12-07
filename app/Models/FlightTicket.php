<?php

namespace App\Models;

use App\Enums\CabinClass;
use App\Enums\PassengerType;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Models\Concerns\HasSeatInventory;
use Database\Factories\FlightTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

/**
 * A block of group seats held under one airline PNR.
 */
class FlightTicket extends Model
{
    /** @use HasFactory<FlightTicketFactory> */
    use HasFactory;

    use HasSeatInventory;

    protected static function booted(): void
    {
        static::creating(function (FlightTicket $flightTicket): void {
            if (filled($flightTicket->slug)) {
                return;
            }

            $slug = (string) Str::uuid();

            while (static::query()->where('slug', $slug)->exists()) {
                $slug = (string) Str::uuid();
            }

            $flightTicket->slug = $slug;
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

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
        'group_region',
        'min_pax',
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
            'min_pax' => 'integer',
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

    /**
     * Apply the catalog search filters: route, airline, departure month or date range, trip type,
     * transit, price ceiling and party size.
     *
     * @param  array{origin?: string|null, destination?: string|null, month?: string|null, date_from?: string|null, date_to?: string|null, date?: string|null, airline?: string|null, airlines?: list<string>|null, trip_type?: string|null, stops?: list<string>|null, max_price?: int|string|null, passengers?: int|string|null}  $filters
     */
    public function isGroupTicket(): bool
    {
        return $this->group_region !== null;
    }

    #[Scope]
    protected function matchingSearch(Builder $query, array $filters): Builder
    {
        $airlines = collect($filters['airlines'] ?? [])->push($filters['airline'] ?? null)->filter()->map(fn (string $code): string => strtoupper($code));
        $stops = collect($filters['stops'] ?? [])->unique();

        $isGroupSearch = (bool) ($filters['group'] ?? false);

        return $query
            ->when($isGroupSearch, fn (Builder $query) => $query->whereNotNull('group_region'), fn (Builder $query) => $query->whereNull('group_region'))
            ->when($isGroupSearch && ($filters['region'] ?? null), fn (Builder $query) => $query->where('group_region', $filters['region']))
            ->when($isGroupSearch && ($filters['passengers'] ?? null), fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('min_pax')->orWhere('min_pax', '<=', (int) $filters['passengers'])))
            ->when($filters['origin'] ?? null, fn (Builder $query, string $origin) => $query->where('origin_code', strtoupper($origin)))
            ->when($filters['destination'] ?? null, fn (Builder $query, string $destination) => $query->where('destination_code', strtoupper($destination)))
            ->when($airlines->isNotEmpty(), fn (Builder $query) => $query->whereHas('airline', fn (Builder $query) => $query->whereIn('code', $airlines->all())))
            ->departingInMonth($filters['month'] ?? null)
            ->departingBetween($filters['date_from'] ?? null, $filters['date_to'] ?? null)
            ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('departure_date', $date))
            ->when($filters['trip_type'] ?? null, fn (Builder $query, string $tripType) => $query->where('trip_type', $tripType))
            ->when($stops->count() === 1, fn (Builder $query) => $stops->first() === 'direct'
                ? $query->where(fn (Builder $query) => $query->whereNull('transit')->orWhere('transit', ''))
                : $query->whereNotNull('transit')->where('transit', '!=', ''))
            ->when($filters['max_price'] ?? null, fn (Builder $query, int|string $maxPrice) => $query->where('price_adult', '<=', (int) $maxPrice))
            ->withSeatsFor($filters['passengers'] ?? null);
    }

    /**
     * Order catalog results, sold out last: cheapest first, earliest departure first, or most seats left first.
     */
    #[Scope]
    protected function sortedForCatalog(Builder $query, ?string $sort): Builder
    {
        $query->orderByRaw('case when '.self::HAS_SEATS_FOR_MINIMUM_GROUP.' then 0 else 1 end');

        return match ($sort) {
            'earliest' => $query->orderBy('departure_date')->orderBy('departure_time'),
            'seats' => $query->orderByRaw('total_seats - booked_seats desc')->orderBy('departure_date'),
            default => $query->orderBy('price_adult')->orderBy('departure_date'),
        };
    }

    public function routeLabel(): string
    {
        return "{$this->origin_code} → {$this->destination_code}";
    }
}
