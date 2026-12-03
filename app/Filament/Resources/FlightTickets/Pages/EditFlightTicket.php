<?php

namespace App\Filament\Resources\FlightTickets\Pages;

use App\Filament\Resources\FlightTickets\FlightTicketResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFlightTicket extends EditRecord
{
    protected static string $resource = FlightTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
