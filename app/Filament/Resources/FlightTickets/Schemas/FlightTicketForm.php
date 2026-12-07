<?php

namespace App\Filament\Resources\FlightTickets\Schemas;

use App\Actions\Catalog\CatalogListing;
use App\Enums\CabinClass;
use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Filament\Support\AirportOptions;
use App\Models\FlightTicket;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class FlightTicketForm
{
    public static function configure(Schema $schema, bool $groupTicket = false): Schema
    {
        $isRoundTrip = fn (Get $get): bool => in_array($get('trip_type'), [TripType::RoundTrip, TripType::RoundTrip->value], true);

        return $schema
            ->components([
                ...($groupTicket ? [
                    Section::make('Tiket Group')
                        ->columns(2)
                        ->columnSpanFull()
                        ->components([
                            Select::make('group_region')
                                ->label('Wilayah')
                                ->options(CatalogListing::REGIONS['group'])
                                ->required(),
                            Select::make('min_pax')
                                ->label('Minimal pax')
                                ->options(array_combine(CatalogListing::PAX_TIERS, array_map(fn (int $pax): string => "{$pax} pax", CatalogListing::PAX_TIERS)))
                                ->default(CatalogListing::PAX_TIERS[0])
                                ->required(),
                        ]),
                ] : []),
                Section::make('PNR & penerbangan pergi')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('pnr')
                            ->label('PNR')
                            ->required()
                            ->maxLength(10)
                            ->regex('/^[A-Za-z0-9]+$/')
                            ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state)),
                        Select::make('airline_id')
                            ->label('Maskapai')
                            ->relationship('airline', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('trip_type')
                            ->label('Tipe perjalanan')
                            ->options(TripType::class)
                            ->default(TripType::RoundTrip)
                            ->live()
                            ->required(),
                        Select::make('origin_code')
                            ->label('Asal')
                            ->options(AirportOptions::all(...))
                            ->searchable()
                            ->required(),
                        Select::make('destination_code')
                            ->label('Tujuan')
                            ->options(AirportOptions::all(...))
                            ->searchable()
                            ->different('origin_code')
                            ->required(),
                        TextInput::make('transit')
                            ->label('Transit')
                            ->placeholder('Kosongkan jika langsung')
                            ->maxLength(50),
                        DatePicker::make('departure_date')
                            ->label('Tgl berangkat')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),
                        TextInput::make('departure_flight_number')
                            ->label('No. penerbangan')
                            ->placeholder('SV 817')
                            ->maxLength(50)
                            ->required(),
                        Section::make()
                            ->columns(2)
                            ->contained(false)
                            ->components([
                                TimePicker::make('departure_time')
                                    ->label('Jam berangkat')
                                    ->seconds(false)
                                    ->required(),
                                TimePicker::make('arrival_time')
                                    ->label('Jam tiba')
                                    ->seconds(false)
                                    ->required(),
                            ]),
                    ]),
                Section::make('Penerbangan pulang')
                    ->columns(4)
                    ->columnSpanFull()
                    ->visible($isRoundTrip)
                    ->components([
                        DatePicker::make('return_date')
                            ->label('Tgl pulang')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->afterOrEqual('departure_date')
                            ->required($isRoundTrip),
                        TextInput::make('return_flight_number')
                            ->label('No. penerbangan')
                            ->maxLength(50)
                            ->required($isRoundTrip),
                        TimePicker::make('return_departure_time')
                            ->label('Jam berangkat')
                            ->seconds(false)
                            ->required($isRoundTrip),
                        TimePicker::make('return_arrival_time')
                            ->label('Jam tiba')
                            ->seconds(false)
                            ->required($isRoundTrip),
                    ]),
                Section::make('Seat & harga')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('total_seats')
                            ->label('Jumlah seat')
                            ->helperText(fn (?FlightTicket $record): ?string => $record ? "Sudah terbooking: {$record->booked_seats} seat" : null)
                            ->integer()
                            ->minValue(fn (?FlightTicket $record): int => max(1, $record->booked_seats ?? 0))
                            ->required(),
                        Select::make('cabin_class')
                            ->label('Kelas')
                            ->options(CabinClass::class)
                            ->default(CabinClass::Economy)
                            ->required(),
                        TextInput::make('baggage_kg')
                            ->label('Bagasi')
                            ->suffix('kg')
                            ->integer()
                            ->minValue(0),
                        TextInput::make('price_adult')
                            ->label('Harga dewasa')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('price_child')
                            ->label('Harga anak')
                            ->helperText('Kosong = sama dengan dewasa')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(0),
                        TextInput::make('price_infant')
                            ->label('Harga bayi')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(0),
                        DatePicker::make('payment_deadline')
                            ->label('Batas pelunasan')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        Select::make('status')
                            ->label('Status')
                            ->options(TicketStatus::class)
                            ->default(TicketStatus::Active)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
