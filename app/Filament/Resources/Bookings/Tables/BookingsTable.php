<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Actions\BookingActions;
use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'bookable' => fn (MorphTo $morphTo) => $morphTo->morphWith([FlightTicket::class => ['airline']]),
            ]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode booking')
                    ->width('10rem')
                    ->weight('bold')
                    ->copyable()
                    ->searchable()
                    ->extraCellAttributes(['class' => 'booking-table-pinned-cell booking-table-pinned-code'])
                    ->extraHeaderAttributes(['class' => 'booking-table-pinned-cell booking-table-pinned-code']),
                TextColumn::make('invoice_number')
                    ->label('No. invoice')
                    ->copyable()
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('contact_name')
                    ->label('Pemesan')
                    ->description(fn (Booking $record): string => $record->contact_phone)
                    ->searchable(['contact_name', 'contact_phone', 'contact_email']),
                TextColumn::make('bookable_type')
                    ->label('Produk')
                    ->formatStateUsing(fn (Booking $record): string => self::productLabel($record))
                    ->description(fn (Booking $record): string => $record->bookable?->departure_date?->translatedFormat('d M Y') ?? '-'),
                TextColumn::make('adult_count')
                    ->label('Pax')
                    ->formatStateUsing(fn (Booking $record): string => (string) ($record->adult_count + $record->child_count + $record->infant_count)),
                TextColumn::make('total_price')
                    ->label('Tagihan')
                    ->formatStateUsing(fn (Booking $record): string => 'Rp'.number_format($record->amountDue(), 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('bookable.pnr')
                    ->label('Kode PNR')
                    ->width('8rem')
                    ->placeholder('-')
                    ->copyable()
                    ->searchable(
                        query: fn (Builder $query, string $search): Builder => $query->whereHasMorph(
                            'bookable',
                            [FlightTicket::class, UmrohPackage::class],
                            fn (Builder $query): Builder => $query->where('pnr', 'like', "%{$search}%"),
                        ),
                    ),
                TextColumn::make('expires_at')
                    ->label('Batas bayar')
                    ->dateTime('d M, H:i')
                    ->color(fn (Booking $record): string => $record->expires_at?->isPast() ? 'danger' : 'gray')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(BookingStatus::class),
                SelectFilter::make('bookable_type')
                    ->label('Produk')
                    ->options([
                        'flight_ticket' => 'Tiket Pesawat',
                        'umroh_package' => 'Paket Umroh',
                    ]),
            ])
            ->recordActions([
                BookingActions::viewInvoice(),
                ViewAction::make(),
                ActionGroup::make([
                    BookingActions::approve(),
                    BookingActions::reject(),
                    BookingActions::editInvoiceNumber(),
                    BookingActions::cancel(),
                ]),
            ]);
    }

    public static function productLabel(Booking $booking): string
    {
        return $booking->productLabel();
    }
}
