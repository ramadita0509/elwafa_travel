<?php

namespace App\Filament\Resources\PaketLaPackages;

use App\Enums\CatalogProductType;
use App\Filament\Resources\PaketLaPackages\Pages\ManagePaketLaPackages;
use App\Filament\Support\CatalogProductResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class PaketLaPackageResource extends CatalogProductResource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAsiaAustralia;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'paket LA';

    protected static ?string $pluralModelLabel = 'Paket LA';

    public static function productType(): CatalogProductType
    {
        return CatalogProductType::PaketLa;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePaketLaPackages::route('/'),
        ];
    }
}
