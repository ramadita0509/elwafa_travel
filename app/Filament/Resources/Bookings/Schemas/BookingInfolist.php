<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Models\Booking;
use App\Models\FlightTicket;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Number;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $rupiah = fn (?int $state): string => $state === null ? '-' : 'Rp'.Number::format($state, locale: 'id');
        $isFlightTicket = fn (Booking $record): bool => $record->bookable instanceof FlightTicket;
        $hasReturnFlight = fn (Booking $record): bool => $record->bookable instanceof FlightTicket
            && $record->bookable->return_date !== null;

        return $schema
            ->columns(3)
            ->components([
                Section::make('Booking')
                    ->columns(2)
                    ->columnSpan(2)
                    ->components([
                        TextEntry::make('code')->label('Kode booking')->weight('bold')->copyable(),
                        TextEntry::make('invoice_number')->label('No. invoice')->weight('bold')->copyable()->placeholder('-'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('bookable.pnr')
                            ->label('PNR')
                            ->weight('bold')
                            ->copyable()
                            ->placeholder('Belum diisi')
                            ->helperText(fn (Booking $record): string => $record->pnrForCustomer() !== null
                                ? 'Sudah tampil di halaman booking pelanggan.'
                                : 'Tampil ke pelanggan setelah booking lunas.'),
                        TextEntry::make('bookable_type')
                            ->label('Produk')
                            ->formatStateUsing(fn (Booking $record): string => BookingsTable::productLabel($record)),
                        TextEntry::make('bookable.departure_date')->label('Berangkat')->date('l, d M Y'),
                        TextEntry::make('bookable.departure_flight_number')
                            ->label('Penerbangan pergi')
                            ->visible($isFlightTicket),
                        TextEntry::make('bookable.departure_time')
                            ->label('Jam berangkat')
                            ->formatStateUsing(fn (?string $state): string => $state === null ? '-' : substr($state, 0, 5))
                            ->visible($isFlightTicket),
                        TextEntry::make('bookable.arrival_time')
                            ->label('Perkiraan tiba')
                            ->formatStateUsing(fn (?string $state): string => $state === null ? '-' : substr($state, 0, 5))
                            ->visible($isFlightTicket),
                        TextEntry::make('bookable.transit')
                            ->label('Transit')
                            ->formatStateUsing(fn (?string $state): string => filled($state) ? $state : 'Langsung')
                            ->visible($isFlightTicket),
                        TextEntry::make('bookable.return_date')
                            ->label('Tanggal pulang')
                            ->date('l, d M Y')
                            ->visible($hasReturnFlight),
                        TextEntry::make('bookable.return_flight_number')
                            ->label('Penerbangan pulang')
                            ->visible($hasReturnFlight),
                        TextEntry::make('bookable.return_departure_time')
                            ->label('Jam berangkat pulang')
                            ->formatStateUsing(fn (?string $state): string => $state === null ? '-' : substr($state, 0, 5))
                            ->visible($hasReturnFlight),
                        TextEntry::make('bookable.return_arrival_time')
                            ->label('Perkiraan tiba pulang')
                            ->formatStateUsing(fn (?string $state): string => $state === null ? '-' : substr($state, 0, 5))
                            ->visible($hasReturnFlight),
                        TextEntry::make('room_type')->label('Tipe kamar')->placeholder('-'),
                        TextEntry::make('adult_count')
                            ->label('Penumpang')
                            ->formatStateUsing(fn (Booking $record): string => "{$record->adult_count} dewasa, {$record->child_count} anak, {$record->infant_count} bayi"),
                        TextEntry::make('expires_at')->label('Batas bayar')->dateTime('d M Y, H:i')->placeholder('-'),
                        TextEntry::make('paid_at')->label('Lunas pada')->dateTime('d M Y, H:i')->placeholder('-'),
                        TextEntry::make('verifier.name')->label('Diverifikasi oleh')->placeholder('-'),
                        TextEntry::make('notes')->label('Catatan')->placeholder('-'),
                    ]),
                Section::make('Pembayaran')
                    ->columnSpan(1)
                    ->components([
                        TextEntry::make('total_price')->label('Harga')->formatStateUsing($rupiah),
                        TextEntry::make('unique_code')->label('Kode unik')->formatStateUsing($rupiah),
                        TextEntry::make('amount_due')
                            ->label('Jumlah transfer')
                            ->state(fn (Booking $record): int => $record->amountDue())
                            ->formatStateUsing($rupiah)
                            ->size('lg')
                            ->weight('bold'),
                    ]),
                Section::make('Kontak pemesan')
                    ->columns(3)
                    ->columnSpanFull()
                    ->components([
                        TextEntry::make('contact_name')->label('Nama'),
                        TextEntry::make('contact_phone')->label('WhatsApp')->copyable(),
                        TextEntry::make('contact_email')->label('Email')->placeholder('-'),
                    ]),
                Section::make('Data penumpang')
                    ->columnSpanFull()
                    ->components([
                        RepeatableEntry::make('passengers')
                            ->hiddenLabel()
                            ->columns(5)
                            ->components([
                                TextEntry::make('full_name')->label('Nama')->state(fn ($record): string => $record->fullName()),
                                TextEntry::make('type')->label('Kategori')->badge(),
                                TextEntry::make('birth_date')->label('Tgl lahir')->date('d/m/Y')->placeholder('-'),
                                TextEntry::make('passport_number')->label('No. paspor')->placeholder('-'),
                                TextEntry::make('passport_expiry')->label('Paspor berlaku s.d.')->date('d/m/Y')->placeholder('-'),
                            ]),
                    ]),
                Section::make('Bukti transfer')
                    ->columnSpanFull()
                    ->components([
                        RepeatableEntry::make('paymentProofs')
                            ->hiddenLabel()
                            ->placeholder('Belum ada bukti transfer')
                            ->columns(4)
                            ->components([
                                ImageEntry::make('file_path')
                                    ->label('Bukti')
                                    ->disk('local')
                                    ->visibility('private')
                                    ->imageHeight(160),
                                TextEntry::make('sender_bank')->label('Dari bank')->placeholder('-')
                                    ->helperText(fn ($record): ?string => $record->sender_name),
                                TextEntry::make('status')->label('Status')->badge()
                                    ->helperText(fn ($record): ?string => $record->rejection_reason),
                                TextEntry::make('created_at')->label('Diunggah')->dateTime('d M Y, H:i'),
                            ]),
                    ]),
            ]);
    }
}
