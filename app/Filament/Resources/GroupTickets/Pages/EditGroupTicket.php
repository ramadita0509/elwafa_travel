<?php

namespace App\Filament\Resources\GroupTickets\Pages;

use App\Filament\Resources\FlightTickets\Pages\EditFlightTicket;
use App\Filament\Resources\GroupTickets\GroupTicketResource;

class EditGroupTicket extends EditFlightTicket
{
    protected static string $resource = GroupTicketResource::class;
}
