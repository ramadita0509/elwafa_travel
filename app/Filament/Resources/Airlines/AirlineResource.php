<?php

namespace App\Filament\Resources\Airlines;

use App\Filament\Resources\Airlines\Pages\ManageAirlines;
use App\Models\Airline;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AirlineResource extends Resource
{
    protected static ?string $model = Airline::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'maskapai';

    protected static ?string $pluralModelLabel = 'Maskapai';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode IATA')
                    ->helperText('2 karakter, mis. SV')
                    ->required()
                    ->minLength(2)
                    ->maxLength(3)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state)),
                TextInput::make('name')
                    ->label('Nama maskapai')
                    ->helperText('Harus sama persis dengan yang ditulis di Excel')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('code')->label('Kode')->weight('bold')->searchable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('flight_tickets_count')->label('Tiket')->counts('flightTickets'),
                TextColumn::make('umroh_packages_count')->label('Paket umroh')->counts('umrohPackages'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Airline $record): bool => $record->flightTickets()->exists() || $record->umrohPackages()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAirlines::route('/'),
        ];
    }
}
