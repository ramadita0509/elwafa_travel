<?php

namespace App\Actions\Catalog;

use App\Models\Airport;
use App\Models\FlightTicket;
use Illuminate\Support\Collection;

/**
 * Destinations that currently have bookable tickets, busiest first, for the app's home screen.
 */
class PopularDestinations
{
    /**
     * @return list<array{code: string, city: string|null, name: string|null, photo_url: string|null, ticket_count: int, starting_price: int}>
     */
    public function handle(int $limit = 8): array
    {
        $tickets = FlightTicket::bookable()->get(['destination_code', 'price_adult']);
        $airports = Airport::whereIn('code', $tickets->pluck('destination_code')->unique())->get()->keyBy('code');

        return $tickets
            ->groupBy('destination_code')
            ->map(function (Collection $destinationTickets, string $code) use ($airports): array {
                $airport = $airports->get($code);

                return [
                    'code' => $code,
                    'city' => $airport?->city,
                    'name' => $airport?->name,
                    'photo_url' => $airport?->photoUrl(),
                    'ticket_count' => $destinationTickets->count(),
                    'starting_price' => (int) $destinationTickets->min('price_adult'),
                ];
            })
            ->sortBy([['ticket_count', 'desc'], ['starting_price', 'asc']])
            ->take($limit)
            ->values()
            ->all();
    }
}
