<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Kelas kabin penerbangan.
 */
enum CabinClass: string implements HasColor, HasLabel
{
    case Economy = 'economy';
    case Business = 'business';
    case First = 'first';

    public function getLabel(): string
    {
        return match ($this) {
            self::Economy => 'Ekonomi',
            self::Business => 'Bisnis',
            self::First => 'First',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Economy => 'gray',
            self::Business => 'info',
            self::First => 'warning',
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
