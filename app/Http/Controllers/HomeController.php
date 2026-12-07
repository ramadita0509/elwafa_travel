<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\CatalogListing;
use App\Actions\Catalog\FlightSearchOptions;
use App\Http\Resources\FlightTicketResource;
use App\Models\Airline;
use App\Models\FlightTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public const int FEATURED_TICKETS = 8;

    public function __invoke(
        Request $request,
        FlightSearchOptions $flightSearchOptions,
        CatalogListing $catalog,
    ): Response {
        $flightOptions = $flightSearchOptions->handle(includeSoldOut: false);
        $availableMonths = collect($flightOptions['months'])->pluck('value');

        $selectedMonth = $availableMonths->contains($request->query('bulan'))
            ? $request->query('bulan')
            : $availableMonths->first();

        return Inertia::render('Home', [
            'selectedMonth' => $selectedMonth,
            'popularDestinations' => $catalog->paketLaDestinations(),
            'flightTickets' => FlightTicketResource::collection(
                FlightTicket::bookable()
                    ->whereNull('group_region')
                    ->departingInMonth($selectedMonth)
                    ->with(['airline', 'originAirport', 'destinationAirport'])
                    ->orderBy('departure_date')
                    ->orderBy('departure_time')
                    ->limit(self::FEATURED_TICKETS)
                    ->get(),
            ),
            'partners' => Airline::query()->orderBy('name')->get(['code', 'name']),
            'searchOptions' => $flightOptions,
            'catalogRegions' => CatalogListing::REGIONS,
        ]);
    }
}
