<?php

namespace App\Filament\Resources\UmrohPackages;

use App\Filament\Resources\UmrohPackages\Pages\CreateUmrohPackage;
use App\Filament\Resources\UmrohPackages\Pages\EditUmrohPackage;
use App\Filament\Resources\UmrohPackages\Pages\ListUmrohPackages;
use App\Filament\Resources\UmrohPackages\Schemas\UmrohPackageForm;
use App\Filament\Resources\UmrohPackages\Tables\UmrohPackagesTable;
use App\Models\UmrohPackage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class UmrohPackageResource extends Resource
{
    protected static ?string $model = UmrohPackage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Produk';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'paket umroh';

    protected static ?string $pluralModelLabel = 'Paket Umroh';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return UmrohPackageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UmrohPackagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUmrohPackages::route('/'),
            'create' => CreateUmrohPackage::route('/create'),
            'edit' => EditUmrohPackage::route('/{record}/edit'),
        ];
    }
}
