<?php

namespace App\Models;

use App\Enums\RoomType;
use App\Enums\TicketStatus;
use App\Models\Concerns\HasSeatInventory;
use Database\Factories\UmrohPackageFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UmrohPackage extends Model
{
    /** @use HasFactory<UmrohPackageFactory> */
    use HasFactory;

    use HasSeatInventory;

    protected static function booted(): void
    {
        static::creating(function (UmrohPackage $umrohPackage): void {
            if (filled($umrohPackage->slug)) {
                return;
            }

            $baseSlug = Str::slug("{$umrohPackage->name}-{$umrohPackage->code}");
            $slug = $baseSlug;
            $suffix = 2;

            while (static::query()->where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $umrohPackage->slug = $slug;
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
        'code',
        'name',
        'image_path',
        'description',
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
        'itinerary',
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
            'itinerary' => 'array',
        ];
    }

    /**
     * Apply the catalog search filters: departure airport, departure month and party size.
     *
     * @param  array{month?: string|null, origin?: string|null, pilgrims?: int|string|null}  $filters
     */
    #[Scope]
    protected function matchingSearch(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['origin'] ?? null, fn (Builder $query, string $origin) => $query->where('departure_airport_code', strtoupper($origin)))
            ->departingInMonth($filters['month'] ?? null)
            ->withSeatsFor($filters['pilgrims'] ?? null);
    }

    /**
     * Price per pilgrim for the given room type, or null when that room type is not offered.
     */
    public function priceFor(RoomType $roomType): ?int
    {
        return match ($roomType) {
            RoomType::Quad => $this->price_quad,
            RoomType::Triple => $this->price_triple,
            RoomType::Double => $this->price_double,
        };
    }

    /**
     * Foto unggahan admin, atau foto Masjidil Haram / Masjid Nabawi bawaan secara bergantian.
     */
    public function imageUrl(): string
    {
        if ($this->image_path) {
            return Storage::disk('public')->url($this->image_path);
        }

        return asset($this->id % 2 === 0 ? 'images/umroh/madinah.jpg' : 'images/umroh/makkah.jpg');
    }

    /**
     * Itinerary per hari, berurutan mulai hari ke-1.
     *
     * @return list<array{day: int, title: string, description: ?string}>
     */
    public function itineraryDays(): array
    {
        return collect($this->itinerary ?? [])
            ->filter(fn (array $item): bool => filled($item['title'] ?? null))
            ->values()
            ->map(fn (array $item, int $index): array => [
                'day' => $index + 1,
                'title' => $item['title'],
                'description' => $item['description'] ?? null,
            ])
            ->all();
    }

    /**
     * @return list<string>
     */
    public function includesList(): array
    {
        return self::splitList($this->includes);
    }

    /**
     * @return list<string>
     */
    public function excludesList(): array
    {
        return self::splitList($this->excludes);
    }

    /**
     * Split a semicolon separated facilities cell into its items.
     *
     * @return list<string>
     */
    private static function splitList(?string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(';', (string) $value))));
    }

    public function airline(): BelongsTo
    {
        return $this->belongsTo(Airline::class);
    }

    public function departureAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_code', 'code');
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
