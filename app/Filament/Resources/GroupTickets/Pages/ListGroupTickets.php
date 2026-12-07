<?php

namespace App\Filament\Resources\GroupTickets\Pages;

use App\Filament\Resources\FlightTickets\Pages\ListFlightTickets;
use App\Filament\Resources\GroupTickets\GroupTicketResource;

class ListGroupTickets extends ListFlightTickets
{
    protected static string $resource = GroupTicketResource::class;
}
