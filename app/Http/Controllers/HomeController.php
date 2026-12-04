<?php

namespace App\Http\Controllers;

use App\Http\Resources\FlightTicketResource;
use App\Http\Resources\UmrohPackageResource;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home', [
            'flightTickets' => FlightTicketResource::collection(
                FlightTicket::bookable()
                    ->with(['airline', 'originAirport', 'destinationAirport'])
                    ->orderBy('departure_date')
                    ->limit(6)
                    ->get(),
            ),
            'umrohPackages' => UmrohPackageResource::collection(
                UmrohPackage::bookable()
                    ->with(['airline', 'departureAirport'])
                    ->orderBy('departure_date')
                    ->limit(3)
                    ->get(),
            ),
            'searchOptions' => FlightTicketController::searchOptions(),
        ]);
    }
}
