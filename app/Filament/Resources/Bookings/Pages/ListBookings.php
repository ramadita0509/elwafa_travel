<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ListBookings extends ListRecords
{
    use SearchesManyTerms;

    protected static string $resource = BookingResource::class;

    protected Width|string|null $maxContentWidth = Width::Full;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tab = fn (BookingStatus $status): Tab => Tab::make($status->getLabel())
            ->badge(fn (): int => Booking::where('status', $status)->count())
            ->badgeColor($status->getColor())
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', $status));

        return [
            'all' => Tab::make('Semua'),
            'waiting_verification' => $tab(BookingStatus::WaitingVerification),
            'pending_payment' => $tab(BookingStatus::PendingPayment),
            'paid' => $tab(BookingStatus::Paid),
            'closed' => Tab::make('Dibatalkan / gagal bayar')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Pesanan', static::exportColumns(), dateLabel: 'Tanggal pesan'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Pesanan', static::exportColumns()),
            ]),
        ]);
    }

    /**
     * Columns of both the Export button and "Export yang dipilih".
     *
     * @return array<string, Closure(Model): (string|int|float|null)>
     */
    public static function exportColumns(): array
    {
        return [
            'Kode booking' => fn (Booking $record): string => $record->code,
            'No. invoice' => fn (Booking $record): ?string => $record->invoice_number,
            'Tanggal pesan' => fn (Booking $record): string => $record->created_at->translatedFormat('d M Y H:i'),
            'Pemesan' => fn (Booking $record): string => $record->contact_name,
            'WhatsApp' => fn (Booking $record): ?string => $record->contact_phone,
            'Email' => fn (Booking $record): ?string => $record->contact_email,
            'Produk' => fn (Booking $record): string => $record->productLabel(),
            'Keberangkatan' => fn (Booking $record): ?string => $record->bookable?->departure_date?->translatedFormat('d M Y'),
            'PNR' => fn (Booking $record): ?string => $record->bookable?->pnr,
            'Pax' => fn (Booking $record): int => $record->adult_count + $record->child_count + $record->infant_count,
            'Tagihan (Rp)' => fn (Booking $record): int => $record->amountDue(),
            'Status' => fn (Booking $record): string => $record->status->getLabel(),
            'Batas bayar' => fn (Booking $record): ?string => $record->expires_at?->translatedFormat('d M Y H:i'),
            'Dibayar' => fn (Booking $record): ?string => $record->paid_at?->translatedFormat('d M Y H:i'),
        ];
    }
}
