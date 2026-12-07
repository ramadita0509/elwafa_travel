<?php

namespace App\Actions\Catalog;

use App\Models\FlightTicket;
use Illuminate\Support\Collection;

/**
 * What the current route, date range and party size have on offer, for the results page:
 * departure dates with their lowest fare, airlines with their schedule count, and the fare range.
 * The sidebar filters are left out so every choice stays visible while it is toggled.
 */
class FlightSearchFacets
{
    public const array BASE_FILTERS = ['origin', 'destination', 'month', 'date_from', 'date_to', 'passengers', 'group', 'region'];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{total: int, dates: list<array{date: string, count: int, lowest_price: int}>, airlines: list<array{code: string, name: string, count: int}>, price: array{min: int, max: int}}
     */
    public function handle(array $filters): array
    {
        /** @var Collection<int, FlightTicket> $tickets */
        $tickets = FlightTicket::searchable()
            ->matchingSearch(array_intersect_key($filters, array_flip(self::BASE_FILTERS)))
            ->with('airline')
            ->get(['id', 'airline_id', 'departure_date', 'price_adult']);

        return [
            'total' => $tickets->count(),
            'dates' => $tickets
                ->groupBy(fn (FlightTicket $ticket): string => $ticket->departure_date->toDateString())
                ->sortKeys()
                ->map(fn (Collection $group, string $date): array => [
                    'date' => $date,
                    'count' => $group->count(),
                    'lowest_price' => (int) $group->min('price_adult'),
                ])
                ->values()
                ->all(),
            'airlines' => $tickets
                ->groupBy('airline.code')
                ->map(fn (Collection $group, string $code): array => [
                    'code' => $code,
                    'name' => $group->first()->airline->name,
                    'count' => $group->count(),
                ])
                ->sortBy('name')
                ->values()
                ->all(),
            'price' => [
                'min' => (int) $tickets->min('price_adult'),
                'max' => (int) $tickets->max('price_adult'),
            ],
        ];
    }
}
