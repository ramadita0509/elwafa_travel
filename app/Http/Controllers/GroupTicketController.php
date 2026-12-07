<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\CatalogListing;
use App\Actions\Catalog\FlightSearchFacets;
use App\Actions\Catalog\FlightSearchOptions;
use App\Http\Requests\ListFlightTicketsRequest;
use App\Http\Resources\FlightTicketResource;
use App\Models\FlightTicket;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tiket Group: group seat flights searched with the same filters as regular flight tickets.
 */
class GroupTicketController extends Controller
{
    public function index(ListFlightTicketsRequest $request, FlightSearchOptions $searchOptions, FlightSearchFacets $facets, ?string $slug = null): Response
    {
        $regions = CatalogListing::REGIONS['group'];
        abort_if($slug !== null && ! isset($regions[$slug]), 404);

        $filters = $request->filters();
        $searchFilters = [...$filters, 'group' => true, 'region' => $slug];

        $tickets = FlightTicket::searchable()
            ->matchingSearch($searchFilters)
            ->with(['airline', 'originAirport', 'destinationAirport'])
            ->sortedForCatalog($filters['sort'] ?? null)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('FlightTickets/Index', [
            'tickets' => FlightTicketResource::collection($tickets),
            'filters' => (object) $filters,
            'searchOptions' => $searchOptions->handle(groupTickets: true),
            'facets' => $facets->handle($searchFilters),
            'group' => [
                'title' => $slug === null ? 'Tiket Group' : "Tiket Group {$regions[$slug]}",
                'region' => $slug,
                'regions' => collect($regions)->map(fn (string $name, string $key): array => ['slug' => $key, 'name' => $name])->values(),
            ],
        ]);
    }
}
