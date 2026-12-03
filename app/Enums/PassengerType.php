<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Kategori usia penumpang.
 */
enum PassengerType: string implements HasColor, HasLabel
{
    case Adult = 'adult';
    case Child = 'child';
    case Infant = 'infant';

    public function getLabel(): string
    {
        return match ($this) {
            self::Adult => 'Dewasa',
            self::Child => 'Anak',
            self::Infant => 'Bayi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Adult => 'gray',
            self::Child => 'gray',
            self::Infant => 'gray',
        };
    }
}
