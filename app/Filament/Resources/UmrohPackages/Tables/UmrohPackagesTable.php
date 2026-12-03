<?php

namespace App\Filament\Resources\UmrohPackages\Tables;

use App\Enums\TicketStatus;
use App\Models\UmrohPackage;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UmrohPackagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('airline'))
            ->defaultSort('departure_date')
            ->columns([
                TextColumn::make('name')
                    ->label('Paket')
                    ->weight('bold')
                    ->description(fn (UmrohPackage $record): string => "{$record->code} · {$record->duration_days} hari")
                    ->searchable(['name', 'code']),
                TextColumn::make('departure_date')
                    ->label('Berangkat')
                    ->date('d M Y')
                    ->description(fn (UmrohPackage $record): string => 'Pulang '.$record->return_date->translatedFormat('d M Y'))
                    ->sortable(),
                TextColumn::make('airline.name')
                    ->label('Maskapai')
                    ->description(fn (UmrohPackage $record): string => "Dari {$record->departure_airport_code}"),
                TextColumn::make('booked_seats')
                    ->label('Seat')
                    ->formatStateUsing(fn (UmrohPackage $record): string => "{$record->booked_seats} / {$record->total_seats}")
                    ->description(fn (UmrohPackage $record): string => 'Sisa '.$record->availableSeats())
                    ->color(fn (UmrohPackage $record): string => $record->availableSeats() <= 5 ? 'warning' : 'gray')
                    ->sortable(),
                TextColumn::make('price_quad')
                    ->label('Harga Quad')
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                Filter::make('upcoming')
                    ->label('Hanya yang akan berangkat')
                    ->query(fn (Builder $query): Builder => $query->whereDate('departure_date', '>=', today()))
                    ->default(),
                SelectFilter::make('airline')
                    ->label('Maskapai')
                    ->relationship('airline', 'name')
                    ->preload(),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(TicketStatus::class),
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
