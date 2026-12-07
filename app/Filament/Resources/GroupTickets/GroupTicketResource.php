<?php

namespace App\Filament\Resources\GroupTickets;

use App\Filament\Resources\FlightTickets\FlightTicketResource;
use App\Filament\Resources\FlightTickets\Schemas\FlightTicketForm;
use App\Filament\Resources\GroupTickets\Pages\CreateGroupTicket;
use App\Filament\Resources\GroupTickets\Pages\EditGroupTicket;
use App\Filament\Resources\GroupTickets\Pages\ListGroupTickets;
use App\Models\FlightTicket;
use BackedEnum;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Group seat flights: flight tickets with a region and a minimum group size.
 */
class GroupTicketResource extends FlightTicketResource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'tiket group';

    protected static ?string $pluralModelLabel = 'Tiket Group';

    /**
     * @return Builder<FlightTicket>
     */
    public static function getEloquentQuery(): Builder
    {
        return FlightTicket::query()->whereNotNull('group_region');
    }

    public static function form(Schema $schema): Schema
    {
        return FlightTicketForm::configure($schema, groupTicket: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGroupTickets::route('/'),
            'create' => CreateGroupTicket::route('/create'),
            'edit' => EditGroupTicket::route('/{record}/edit'),
        ];
    }
}
