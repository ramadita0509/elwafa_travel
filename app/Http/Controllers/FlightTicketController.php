<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\FlightSearchFacets;
use App\Actions\Catalog\FlightSearchOptions;
use App\Enums\TicketStatus;
use App\Http\Requests\ListFlightTicketsRequest;
use App\Http\Resources\FlightTicketResource;
use App\Models\FlightTicket;
use Inertia\Inertia;
use Inertia\Response;

class FlightTicketController extends Controller
{
    public function index(ListFlightTicketsRequest $request, FlightSearchOptions $searchOptions, FlightSearchFacets $facets): Response
    {
        $filters = $request->filters();

        $tickets = FlightTicket::searchable()
            ->matchingSearch($filters)
            ->with(['airline', 'originAirport', 'destinationAirport'])
            ->sortedForCatalog($filters['sort'] ?? null)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('FlightTickets/Index', [
            'tickets' => FlightTicketResource::collection($tickets),
            'filters' => (object) $filters,
            'searchOptions' => $searchOptions->handle(),
            'facets' => $facets->handle($filters),
        ]);
    }

    public function show(FlightTicket $flightTicket): Response
    {
        abort_if($flightTicket->status !== TicketStatus::Active, 404);

        $flightTicket->load(['airline', 'originAirport', 'destinationAirport']);

        return Inertia::render('FlightTickets/Show', [
            'ticket' => FlightTicketResource::make($flightTicket)->resolve(),
        ]);
    }
}
