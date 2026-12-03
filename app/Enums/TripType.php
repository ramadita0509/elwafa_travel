<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Tipe perjalanan tiket pesawat.
 */
enum TripType: string implements HasColor, HasLabel
{
    case RoundTrip = 'round_trip';
    case OneWay = 'one_way';

    public function getLabel(): string
    {
        return match ($this) {
            self::RoundTrip => 'Pulang Pergi',
            self::OneWay => 'Sekali Jalan',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::RoundTrip => 'info',
            self::OneWay => 'gray',
        };
    }

    /**
     * Resolve a case from a spreadsheet cell, accepting either the label or the stored value.
     */
    public static function fromSpreadsheet(string $value): ?self
    {
        $normalized = mb_strtolower(trim($value));

        foreach (self::cases() as $case) {
            if ($normalized === mb_strtolower($case->getLabel()) || $normalized === $case->value) {
                return $case;
            }
        }

        return null;
    }
}
