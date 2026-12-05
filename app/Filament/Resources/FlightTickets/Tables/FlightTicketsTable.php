<?php

namespace App\Filament\Resources\FlightTickets\Tables;

use App\Enums\TicketStatus;
use App\Enums\TripType;
use App\Models\FlightTicket;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FlightTicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('airline'))
            ->defaultSort('departure_date')
            ->columns([
                TextColumn::make('pnr')
                    ->label('PNR')
                    ->weight('bold')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('airline.name')
                    ->label('Maskapai')
                    ->description(fn (FlightTicket $record): string => $record->departure_flight_number)
                    ->searchable(),
                TextColumn::make('origin_code')
                    ->label('Rute')
                    ->formatStateUsing(fn (FlightTicket $record): string => $record->routeLabel())
                    ->description(fn (FlightTicket $record): ?string => $record->transit ? "Transit {$record->transit}" : 'Langsung')
                    ->searchable(['origin_code', 'destination_code']),
                TextColumn::make('departure_date')
                    ->label('Berangkat')
                    ->date('d M Y')
                    ->description(fn (FlightTicket $record): string => substr($record->departure_time, 0, 5).' - '.substr($record->arrival_time, 0, 5))
                    ->sortable(),
                TextColumn::make('trip_type')
                    ->label('Tipe')
                    ->badge()
                    ->description(fn (FlightTicket $record): ?string => $record->return_date?->translatedFormat('\P\u\l\a\n\g d M')),
                TextColumn::make('booked_seats')
                    ->label('Seat')
                    ->formatStateUsing(fn (FlightTicket $record): string => "{$record->booked_seats} / {$record->total_seats}")
                    ->description(fn (FlightTicket $record): string => 'Sisa '.$record->availableSeats())
                    ->color(fn (FlightTicket $record): string => $record->availableSeats() <= 5 ? 'warning' : 'gray')
                    ->sortable(),
                TextColumn::make('price_adult')
                    ->label('Harga dewasa')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (FlightTicket $record): string => $record->status === TicketStatus::Active && $record->availableSeats() === 0
                        ? 'Habis'
                        : $record->status->getLabel())
                    ->color(fn (FlightTicket $record): string => match (true) {
                        $record->status === TicketStatus::Inactive => $record->status->getColor(),
                        $record->availableSeats() === 0 => 'danger',
                        default => $record->status->getColor(),
                    }),
                TextColumn::make('updated_at')
                    ->label('Diubah')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('upcoming')
                    ->label('Hanya yang akan berangkat')
                    ->query(fn (Builder $query): Builder => $query->whereDate('departure_date', '>=', today()))
                    ->default(),
                SelectFilter::make('airline')
                    ->label('Maskapai')
                    ->relationship('airline', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('trip_type')
                    ->label('Tipe')
                    ->options(TripType::class),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'active' => TicketStatus::Active->getLabel(),
                        'sold_out' => 'Habis',
                        'inactive' => TicketStatus::Inactive->getLabel(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'active' => $query
                            ->where('status', TicketStatus::Active)
                            ->whereColumn('booked_seats', '<', 'total_seats'),
                        'sold_out' => $query
                            ->where('status', TicketStatus::Active)
                            ->whereColumn('booked_seats', '>=', 'total_seats'),
                        'inactive' => $query->where('status', TicketStatus::Inactive),
                        default => $query,
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
