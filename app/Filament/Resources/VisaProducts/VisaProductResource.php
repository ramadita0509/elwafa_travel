<?php

namespace App\Filament\Resources\VisaProducts;

use App\Enums\CatalogProductType;
use App\Filament\Resources\VisaProducts\Pages\ManageVisaProducts;
use App\Filament\Support\CatalogProductResource;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class VisaProductResource extends CatalogProductResource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'visa';

    protected static ?string $pluralModelLabel = 'Visa';

    public static function productType(): CatalogProductType
    {
        return CatalogProductType::Visa;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVisaProducts::route('/'),
        ];
    }
}
