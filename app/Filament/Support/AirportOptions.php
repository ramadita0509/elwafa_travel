<?php

namespace App\Filament\Support;

use App\Models\Airport;

/**
 * Airport choices for admin forms, keyed by IATA code.
 */
class AirportOptions
{
    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return Airport::query()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn (Airport $airport): array => [$airport->code => "{$airport->code} - {$airport->city} ({$airport->name})"])
            ->all();
    }
}
