<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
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
            'invoices' => Tab::make('Invoice')
                ->badge(fn (): int => Booking::where('status', BookingStatus::Paid)->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', BookingStatus::Paid)),
            'waiting_verification' => $tab(BookingStatus::WaitingVerification),
            'pending_payment' => $tab(BookingStatus::PendingPayment),
            'paid' => $tab(BookingStatus::Paid),
            'closed' => Tab::make('Batal / kedaluwarsa')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired])),
        ];
    }
}
