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
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FlightTicketController extends Controller
{
    public function index(ListFlightTicketsRequest $request): AnonymousResourceCollection
    {
        return FlightTicketResource::collection(
            FlightTicket::bookable()
                ->matchingSearch($request->filters())
                ->with(['airline', 'originAirport', 'destinationAirport'])
                ->orderBy('departure_date')
                ->orderBy('departure_time')
                ->paginate(20)
                ->withQueryString(),
        );
    }

    public function searchOptions(FlightSearchOptions $searchOptions): JsonResponse
    {
        return response()->json(['data' => $searchOptions->handle()]);
    }

    /**
     * Departure dates with their lowest fare, airlines and fare range for the current search.
     */
    public function facets(ListFlightTicketsRequest $request, FlightSearchFacets $facets): JsonResponse
    {
        return response()->json(['data' => $facets->handle($request->filters())]);
    }

    public function show(FlightTicket $flightTicket): FlightTicketResource
    {
        abort_if($flightTicket->status !== TicketStatus::Active, 404);

        return FlightTicketResource::make($flightTicket->load(['airline', 'originAirport', 'destinationAirport']));
    }
}
