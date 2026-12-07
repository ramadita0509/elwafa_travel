<?php

namespace App\Filament\Resources\FlightTickets;

use App\Filament\Resources\FlightTickets\Pages\CreateFlightTicket;
use App\Filament\Resources\FlightTickets\Pages\EditFlightTicket;
use App\Filament\Resources\FlightTickets\Pages\ListFlightTickets;
use App\Filament\Resources\FlightTickets\Schemas\FlightTicketForm;
use App\Filament\Resources\FlightTickets\Tables\FlightTicketsTable;
use App\Models\FlightTicket;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FlightTicketResource extends Resource
{
    protected static ?string $model = FlightTicket::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'tiket pesawat';

    protected static ?string $pluralModelLabel = 'Tiket Pesawat';

    protected static ?string $recordTitleAttribute = 'pnr';

    /**
     * @return Builder<FlightTicket>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNull('group_region');
    }

    public static function form(Schema $schema): Schema
    {
        return FlightTicketForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FlightTicketsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlightTickets::route('/'),
            'create' => CreateFlightTicket::route('/create'),
            'edit' => EditFlightTicket::route('/{record}/edit'),
        ];
    }
}
