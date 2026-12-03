<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Actions\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Tables\BookingsTable;
use App\Models\Booking;
use App\Models\FlightTicket;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PendingVerifications extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Menunggu verifikasi pembayaran';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Booking::query()
                    ->where('status', BookingStatus::WaitingVerification)
                    ->with(['bookable' => fn (MorphTo $morphTo) => $morphTo->morphWith([FlightTicket::class => ['airline']])])
            )
            ->defaultSort('expires_at')
            ->paginated([5, 10])
            ->emptyStateHeading('Tidak ada bukti transfer yang menunggu')
            ->emptyStateIcon('heroicon-o-check-circle')
            ->columns([
                TextColumn::make('code')->label('Kode booking')->weight('bold'),
                TextColumn::make('contact_name')->label('Pemesan')->description(fn (Booking $record): string => $record->contact_phone),
                TextColumn::make('bookable_type')->label('Produk')->formatStateUsing(fn (Booking $record): string => BookingsTable::productLabel($record)),
                TextColumn::make('total_price')
                    ->label('Jumlah transfer')
                    ->formatStateUsing(fn (Booking $record): string => 'Rp'.number_format($record->amountDue(), 0, ',', '.')),
                TextColumn::make('expires_at')->label('Batas bayar')->dateTime('d M, H:i'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Lihat bukti')
                    ->color('gray')
                    ->url(fn (Booking $record): string => BookingResource::getUrl('view', ['record' => $record])),
                BookingActions::approve(),
            ]);
    }
}
