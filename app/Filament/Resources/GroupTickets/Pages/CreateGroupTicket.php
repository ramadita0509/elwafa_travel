<?php

namespace App\Filament\Resources\GroupTickets\Pages;

use App\Filament\Resources\FlightTickets\Pages\CreateFlightTicket;
use App\Filament\Resources\GroupTickets\GroupTicketResource;

class CreateGroupTicket extends CreateFlightTicket
{
    protected static string $resource = GroupTicketResource::class;
}
