<?php

namespace App\Http\Resources;

use App\Enums\RoomType;
use App\Models\UmrohPackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UmrohPackage
 */
class UmrohPackageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'code' => $this->code,
            'name' => $this->name,
            'image_url' => $this->imageUrl(),
            'description' => $this->description,
            'duration_days' => $this->duration_days,
            'departure_date' => $this->departure_date->toDateString(),
            'return_date' => $this->return_date->toDateString(),
            'airline' => ['code' => $this->airline->code, 'name' => $this->airline->name],
            'departure_airport' => [
                'code' => $this->departure_airport_code,
                'city' => $this->whenLoaded('departureAirport', fn () => $this->departureAirport?->city),
            ],
            'route' => $this->route,
            'hotel_makkah' => ['name' => $this->hotel_makkah, 'stars' => $this->hotel_makkah_stars],
            'hotel_madinah' => ['name' => $this->hotel_madinah, 'stars' => $this->hotel_madinah_stars],
            'available_seats' => $this->availableSeats(),
            'is_bookable' => $this->isBookable(),
            'room_prices' => collect(RoomType::cases())
                ->map(fn (RoomType $roomType): array => [
                    'value' => $roomType->value,
                    'label' => $roomType->getLabel(),
                    'price' => $this->priceFor($roomType),
                ])
                ->filter(fn (array $room): bool => $room['price'] !== null)
                ->values(),
            'starting_price' => $this->price_quad,
            'includes' => $this->includesList(),
            'excludes' => $this->excludesList(),
            'itinerary' => $this->itineraryDays(),
            'down_payment' => $this->down_payment,
            'payment_deadline' => $this->payment_deadline?->toDateString(),
            'notes' => $this->notes,
        ];
    }
}
