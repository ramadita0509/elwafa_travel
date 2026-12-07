<?php

namespace App\Actions\Catalog;

use App\Models\Airline;
use App\Models\Airport;
use App\Models\FlightTicket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The origins, destinations, airlines and months that currently have bookable tickets,
 * so search forms only offer choices that return results.
 */
class FlightSearchOptions
{
    /**
     * @return array{origins: list<array{code: string, label: string}>, destinations: list<array{code: string, label: string}>, airlines: list<array{code: string, label: string}>, months: list<array{value: string, label: string, short_label: string, count: int}>, last_departure: string|null}
     */
    public function handle(bool $groupTickets = false, bool $includeSoldOut = true): array
    {
        $tickets = FlightTicket::searchable()
            ->when(! $includeSoldOut, fn ($query) => $query->whereRaw(FlightTicket::HAS_SEATS_FOR_MINIMUM_GROUP))
            ->when($groupTickets, fn ($query) => $query->whereNotNull('group_region'), fn ($query) => $query->whereNull('group_region'))
            ->get(['origin_code', 'destination_code', 'airline_id', 'departure_date']);
        $airports = Airport::whereIn('code', $tickets->pluck('origin_code')->merge($tickets->pluck('destination_code'))->unique())->get()->keyBy('code');

        $airportOptions = fn (string $column): array => $tickets->pluck($column)->unique()->sort()
            ->map(fn (string $code): array => [
                'code' => $code,
                'label' => $airports->has($code) ? "{$airports[$code]->city} ({$code})" : $code,
            ])
            ->values()
            ->all();

        return [
            'origins' => $airportOptions('origin_code'),
            'destinations' => $airportOptions('destination_code'),
            'airlines' => Airline::whereIn('id', $tickets->pluck('airline_id')->unique())->orderBy('name')->get()
                ->map(fn (Airline $airline): array => ['code' => $airline->code, 'label' => $airline->name])
                ->all(),
            'months' => self::months($tickets->pluck('departure_date')),
            'last_departure' => $tickets->max('departure_date')?->toDateString(),
        ];
    }

    /**
     * Distinct departure months, in order, with how many departures fall in each.
     *
     * @param  Collection<int, Carbon>  $dates
     * @return list<array{value: string, label: string, short_label: string, count: int}>
     */
    public static function months(Collection $dates): array
    {
        return $dates
            ->countBy(fn (Carbon $date): string => $date->format('Y-m'))
            ->sortKeys()
            ->map(function (int $count, string $month): array {
                $date = Carbon::createFromFormat('Y-m', $month)->locale('id');

                return [
                    'value' => $month,
                    'label' => $date->translatedFormat('F Y'),
                    'short_label' => $date->translatedFormat('M Y'),
                    'count' => $count,
                ];
            })
            ->values()
            ->all();
    }
}
