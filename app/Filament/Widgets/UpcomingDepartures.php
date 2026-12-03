<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Filament\Resources\FlightTickets\FlightTicketResource;
use App\Models\FlightTicket;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingDepartures extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Keberangkatan tiket terdekat';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                FlightTicket::query()
                    ->with('airline')
                    ->where('status', TicketStatus::Active)
                    ->whereDate('departure_date', '>=', today())
            )
            ->defaultSort('departure_date')
            ->paginated([5, 10])
            ->recordUrl(fn (FlightTicket $record): string => FlightTicketResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('departure_date')->label('Berangkat')->date('d M Y'),
                TextColumn::make('airline.name')->label('Maskapai')->description(fn (FlightTicket $record): string => $record->departure_flight_number),
                TextColumn::make('origin_code')->label('Rute')->formatStateUsing(fn (FlightTicket $record): string => $record->routeLabel()),
                TextColumn::make('pnr')->label('PNR'),
                TextColumn::make('booked_seats')
                    ->label('Terisi')
                    ->formatStateUsing(fn (FlightTicket $record): string => "{$record->booked_seats} / {$record->total_seats} (".(int) round($record->booked_seats / max(1, $record->total_seats) * 100).'%)')
                    ->color(fn (FlightTicket $record): string => $record->availableSeats() <= 5 ? 'warning' : 'gray'),
            ]);
    }
}
