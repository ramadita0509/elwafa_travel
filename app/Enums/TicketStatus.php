<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Status tampil sebuah tiket atau paket umroh di website.
 */
enum TicketStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'gray',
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
