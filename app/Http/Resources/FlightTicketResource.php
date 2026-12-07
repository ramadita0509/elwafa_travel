<?php

namespace App\Http\Resources;

use App\Actions\Catalog\CatalogListing;
use App\Enums\PassengerType;
use App\Models\FlightTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin FlightTicket
 */
class FlightTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'airline' => ['code' => $this->airline->code, 'name' => $this->airline->name],
            'trip_type' => ['value' => $this->trip_type->value, 'label' => $this->trip_type->getLabel()],
            'origin' => $this->airportSummary($this->origin_code, 'originAirport'),
            'destination' => $this->airportSummary($this->destination_code, 'destinationAirport'),
            'departure_date' => $this->departure_date->toDateString(),
            'departure_flight_number' => $this->departure_flight_number,
            'departure_time' => substr((string) $this->departure_time, 0, 5),
            'arrival_time' => substr((string) $this->arrival_time, 0, 5),
            'transit' => $this->transit,
            'return_date' => $this->return_date?->toDateString(),
            'return_flight_number' => $this->return_flight_number,
            'return_departure_time' => $this->return_departure_time ? substr((string) $this->return_departure_time, 0, 5) : null,
            'return_arrival_time' => $this->return_arrival_time ? substr((string) $this->return_arrival_time, 0, 5) : null,
            'cabin_class' => $this->cabin_class->getLabel(),
            'baggage_kg' => $this->baggage_kg,
            'available_seats' => $this->availableSeats(),
            'sold_out' => $this->isSoldOut(),
            'group_region' => $this->group_region,
            'group_region_name' => $this->group_region === null ? null : (CatalogListing::REGIONS['group'][$this->group_region] ?? $this->group_region),
            'min_pax' => $this->min_pax,
            'is_bookable' => $this->isBookable(),
            'prices' => [
                PassengerType::Adult->value => $this->priceFor(PassengerType::Adult),
                PassengerType::Child->value => $this->priceFor(PassengerType::Child),
                PassengerType::Infant->value => $this->priceFor(PassengerType::Infant),
            ],
            'payment_deadline' => $this->payment_deadline?->toDateString(),
            'notes' => $this->notes,
        ];
    }

    /**
     * @return array{code: string, city: string|null, name: string|null}
     */
    private function airportSummary(string $code, string $relation): array
    {
        $airport = $this->relationLoaded($relation) ? $this->getRelation($relation) : null;

        return ['code' => $code, 'city' => $airport?->city, 'name' => $airport?->name];
    }
}
