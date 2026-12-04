<?php

namespace App\Filament\Resources\UmrohPackages\Schemas;

use App\Enums\TicketStatus;
use App\Filament\Support\AirportOptions;
use App\Models\UmrohPackage;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UmrohPackageForm
{
    public static function configure(Schema $schema): Schema
    {
        $stars = [1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'];

        return $schema
            ->components([
                Section::make('Paket')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('code')
                            ->label('Kode paket')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state)),
                        TextInput::make('name')
                            ->label('Nama paket')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),
                        TextInput::make('duration_days')
                            ->label('Jumlah hari')
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        DatePicker::make('departure_date')
                            ->label('Tgl berangkat')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->required(),
                        DatePicker::make('return_date')
                            ->label('Tgl pulang')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->afterOrEqual('departure_date')
                            ->required(),
                        Select::make('airline_id')
                            ->label('Maskapai')
                            ->relationship('airline', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('pnr')
                            ->label('PNR')
                            ->maxLength(10),
                        Select::make('departure_airport_code')
                            ->label('Bandara keberangkatan')
                            ->options(AirportOptions::all(...))
                            ->searchable()
                            ->required(),
                        TextInput::make('route')
                            ->label('Rute')
                            ->placeholder('CGK-JED // MED-CGK')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Section::make('Foto & deskripsi')
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        FileUpload::make('image_path')
                            ->label('Foto paket')
                            ->helperText('Kosong = memakai foto Masjidil Haram / Masjid Nabawi bawaan. Maks 4 MB.')
                            ->image()
                            ->disk('public')
                            ->directory('umroh-packages')
                            ->visibility('public')
                            ->maxSize(4096),
                        Textarea::make('description')
                            ->label('Deskripsi paket')
                            ->helperText('Gambaran singkat paket yang tampil di halaman detail.')
                            ->rows(6),
                    ]),
                Section::make('Hotel')
                    ->columns(4)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('hotel_makkah')
                            ->label('Hotel Makkah')
                            ->maxLength(255)
                            ->columnSpan(3),
                        Select::make('hotel_makkah_stars')
                            ->label('Bintang')
                            ->options($stars),
                        TextInput::make('hotel_madinah')
                            ->label('Hotel Madinah')
                            ->maxLength(255)
                            ->columnSpan(3),
                        Select::make('hotel_madinah_stars')
                            ->label('Bintang')
                            ->options($stars),
                    ]),
                Section::make('Seat & harga per orang')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextInput::make('total_seats')
                            ->label('Jumlah seat')
                            ->helperText(fn (?UmrohPackage $record): ?string => $record ? "Sudah terbooking: {$record->booked_seats} seat" : null)
                            ->integer()
                            ->minValue(fn (?UmrohPackage $record): int => max(1, $record->booked_seats ?? 0))
                            ->required(),
                        TextInput::make('down_payment')
                            ->label('Uang muka (DP)')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(0),
                        DatePicker::make('payment_deadline')
                            ->label('Batas pelunasan')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                        TextInput::make('price_quad')
                            ->label('Harga Quad (ber-4)')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(1)
                            ->required(),
                        TextInput::make('price_triple')
                            ->label('Harga Triple (ber-3)')
                            ->helperText('Kosong = tidak tersedia')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(1),
                        TextInput::make('price_double')
                            ->label('Harga Double (ber-2)')
                            ->helperText('Kosong = tidak tersedia')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(1),
                    ]),
                Section::make('Itinerary')
                    ->description('Urutan item = urutan hari (item pertama = hari ke-1).')
                    ->columnSpanFull()
                    ->components([
                        Repeater::make('itinerary')
                            ->hiddenLabel()
                            ->addActionLabel('Tambah hari')
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->collapsible()
                            ->reorderableWithButtons()
                            ->defaultItems(0)
                            ->components([
                                TextInput::make('title')
                                    ->label('Judul hari')
                                    ->placeholder('Tiba di Jeddah, menuju Makkah')
                                    ->required()
                                    ->maxLength(255),
                                Textarea::make('description')
                                    ->label('Kegiatan')
                                    ->rows(2),
                            ]),
                    ]),
                Section::make('Keterangan')
                    ->columns(2)
                    ->columnSpanFull()
                    ->components([
                        Textarea::make('includes')
                            ->label('Termasuk')
                            ->helperText('Pisahkan dengan titik koma (;)')
                            ->rows(3),
                        Textarea::make('excludes')
                            ->label('Tidak termasuk')
                            ->helperText('Pisahkan dengan titik koma (;)')
                            ->rows(3),
                        Select::make('status')
                            ->label('Status')
                            ->options(TicketStatus::class)
                            ->default(TicketStatus::Active)
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3),
                    ]),
            ]);
    }
}
