<?php

namespace App\Filament\Resources\FlightTickets\Pages;

use App\Filament\Resources\FlightTickets\FlightTicketResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFlightTickets extends ListRecords
{
    protected static string $resource = FlightTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
