<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Catalog\FlightSearchFacets;
use App\Actions\Catalog\FlightSearchOptions;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListFlightTicketsRequest;
use App\Http\Resources\FlightTicketResource;
use App\Models\FlightTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Regular flight tickets, or Tiket Group when `group=1` (optionally narrowed by `region`).
 * Sold-out tickets stay listed, last, like on the website.
 */
class FlightTicketController extends Controller
{
    public function index(ListFlightTicketsRequest $request): AnonymousResourceCollection
    {
        $filters = $request->catalogFilters();

        return FlightTicketResource::collection(
            FlightTicket::searchable()
                ->matchingSearch($filters)
                ->with(['airline', 'originAirport', 'destinationAirport'])
                ->sortedForCatalog($filters['sort'] ?? null)
                ->paginate(20)
                ->withQueryString(),
        );
    }

    public function searchOptions(Request $request, FlightSearchOptions $searchOptions): JsonResponse
    {
        return response()->json(['data' => $searchOptions->handle(groupTickets: $request->boolean('group'))]);
    }

    /**
     * Departure dates with their lowest fare, airlines and fare range for the current search.
     */
    public function facets(ListFlightTicketsRequest $request, FlightSearchFacets $facets): JsonResponse
    {
        return response()->json(['data' => $facets->handle($request->catalogFilters())]);
    }

    public function show(FlightTicket $flightTicket): FlightTicketResource
    {
        abort_if($flightTicket->status !== TicketStatus::Active, 404);

        return FlightTicketResource::make($flightTicket->load(['airline', 'originAirport', 'destinationAirport']));
    }
}
