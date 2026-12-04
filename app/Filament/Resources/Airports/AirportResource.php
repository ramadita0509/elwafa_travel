<?php

namespace App\Filament\Resources\Airports;

use App\Filament\Resources\Airports\Pages\ManageAirports;
use App\Models\Airport;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AirportResource extends Resource
{
    protected static ?string $model = Airport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'bandara';

    protected static ?string $pluralModelLabel = 'Bandara';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode IATA')
                    ->required()
                    ->length(3)
                    ->alpha()
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state)),
                TextInput::make('city')
                    ->label('Kota')
                    ->maxLength(255),
                TextInput::make('name')
                    ->label('Nama bandara')
                    ->required()
                    ->maxLength(255),
                FileUpload::make('photo_path')
                    ->label('Foto kota tujuan')
                    ->helperText('Tampil di kartu "Destinasi Populer" aplikasi Android. Foto lanskap, maks 4 MB.')
                    ->image()
                    ->imageEditor()
                    ->disk('public')
                    ->directory('airports')
                    ->visibility('public')
                    ->maxSize(4096)
                    ->columnSpanFull(),
                TextInput::make('photo_credit')
                    ->label('Kredit foto')
                    ->helperText('Nama fotografer dan lisensi, mis. "Sammy Six · CC BY 2.0". Kosongkan untuk foto milik sendiri.')
                    ->maxLength(255),
                TextInput::make('photo_source_url')
                    ->label('Sumber foto (URL)')
                    ->url()
                    ->maxLength(2048),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                ImageColumn::make('photo_path')->label('Foto')->disk('public')->square(),
                TextColumn::make('code')->label('Kode')->weight('bold')->searchable(),
                TextColumn::make('city')->label('Kota')->searchable(),
                TextColumn::make('name')->label('Nama')->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAirports::route('/'),
        ];
    }
}
