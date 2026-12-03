<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Tipe kamar paket umroh.
 */
enum RoomType: string implements HasColor, HasLabel
{
    case Quad = 'quad';
    case Triple = 'triple';
    case Double = 'double';

    public function getLabel(): string
    {
        return match ($this) {
            self::Quad => 'Quad (ber-4)',
            self::Triple => 'Triple (ber-3)',
            self::Double => 'Double (ber-2)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Quad => 'gray',
            self::Triple => 'gray',
            self::Double => 'gray',
        };
    }
}
