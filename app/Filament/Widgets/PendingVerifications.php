<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\Actions\BookingActions;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PendingVerifications extends TableWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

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
                TextColumn::make('code')->label('Kode booking')->weight('bold')->color('primary'),
                TextColumn::make('contact_name')
                    ->label('Pemesan')
                    ->weight('semibold')
                    ->description(fn (Booking $record): string => "WA {$record->contact_phone}"),
                TextColumn::make('bookable_type')
                    ->label('Jadwal')
                    ->formatStateUsing(fn (Booking $record): string => $record->productLabel())
                    ->description(fn (Booking $record): string => self::scheduleDetail($record)),
                TextColumn::make('adult_count')
                    ->label('Pax')
                    ->formatStateUsing(fn (Booking $record): int => $record->adult_count + $record->child_count + $record->infant_count),
                TextColumn::make('total_price')
                    ->label('Tagihan')
                    ->weight('bold')
                    ->formatStateUsing(fn (Booking $record): string => 'Rp'.number_format($record->amountDue(), 0, ',', '.')),
                TextColumn::make('expires_at')
                    ->label('Batas bayar')
                    ->dateTime('d M, H:i')
                    ->badge()
                    ->color('warning')
                    ->placeholder('-'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Lihat bukti')
                    ->color('gray')
                    ->button()
                    ->outlined()
                    ->url(fn (Booking $record): string => BookingResource::getUrl('view', ['record' => $record])),
                BookingActions::approve()->button(),
            ]);
    }

    /**
     * Departure date plus the PNR for flights or the room type for umroh.
     */
    private static function scheduleDetail(Booking $record): string
    {
        return match (true) {
            $record->bookable instanceof FlightTicket => $record->bookable->departure_date->translatedFormat('j M Y')." · PNR {$record->bookable->pnr}",
            $record->bookable instanceof UmrohPackage => $record->bookable->departure_date->translatedFormat('j M Y').' · Kamar '.($record->room_type?->getLabel() ?? '-'),
            default => '',
        };
    }
}
