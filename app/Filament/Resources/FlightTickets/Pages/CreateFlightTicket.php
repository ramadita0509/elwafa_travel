<?php

namespace App\Filament\Resources\FlightTickets\Pages;

use App\Filament\Resources\FlightTickets\FlightTicketResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFlightTicket extends CreateRecord
{
    protected static string $resource = FlightTicketResource::class;
}
