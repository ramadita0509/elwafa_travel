<?php

namespace App\Actions\Catalog;

use App\Models\Airport;
use App\Models\UmrohPackage;

/**
 * The departure airports and months that currently have bookable umroh packages.
 */
class UmrohSearchOptions
{
    /**
     * @return array{origins: list<array{code: string, label: string}>, months: list<array{value: string, label: string, short_label: string, count: int}>}
     */
    public function handle(): array
    {
        $packages = UmrohPackage::bookable()->get(['departure_airport_code', 'departure_date']);
        $airports = Airport::whereIn('code', $packages->pluck('departure_airport_code')->unique())->get()->keyBy('code');

        return [
            'origins' => $packages->pluck('departure_airport_code')->unique()->sort()
                ->map(fn (string $code): array => [
                    'code' => $code,
                    'label' => $airports->has($code) ? "{$airports[$code]->city} ({$code})" : $code,
                ])
                ->values()
                ->all(),
            'months' => FlightSearchOptions::months($packages->pluck('departure_date')),
        ];
    }
}
