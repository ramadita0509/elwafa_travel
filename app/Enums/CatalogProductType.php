<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Jenis produk katalog (Tiket Group memakai tiket pesawat) yang dijual per rombongan.
 */
enum CatalogProductType: string implements HasLabel
{
    case PaketLa = 'paket-la';
    case Visa = 'visa';

    public function getLabel(): string
    {
        return match ($this) {
            self::PaketLa => 'Paket LA',
            self::Visa => 'Visa',
        };
    }
}
