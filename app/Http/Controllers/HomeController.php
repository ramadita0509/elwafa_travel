<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\FlightSearchOptions;
use App\Actions\Catalog\PopularDestinations;
use App\Actions\Catalog\UmrohSearchOptions;
use App\Http\Resources\FlightTicketResource;
use App\Http\Resources\UmrohPackageResource;
use App\Models\Airline;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public const int FEATURED_TICKETS = 8;

    public const int FEATURED_PACKAGES = 8;

    public function __invoke(
        Request $request,
        FlightSearchOptions $flightSearchOptions,
        UmrohSearchOptions $umrohSearchOptions,
        PopularDestinations $popularDestinations,
    ): Response {
        $flightOptions = $flightSearchOptions->handle();
        $availableMonths = collect($flightOptions['months'])->pluck('value');

        $selectedMonth = $availableMonths->contains($request->query('bulan'))
            ? $request->query('bulan')
            : $availableMonths->first();

        return Inertia::render('Home', [
            'selectedMonth' => $selectedMonth,
            'popularDestinations' => $popularDestinations->handle(),
            'flightTickets' => FlightTicketResource::collection(
                FlightTicket::bookable()
                    ->departingInMonth($selectedMonth)
                    ->with(['airline', 'originAirport', 'destinationAirport'])
                    ->orderBy('departure_date')
                    ->orderBy('departure_time')
                    ->limit(self::FEATURED_TICKETS)
                    ->get(),
            ),
            'umrohPackages' => UmrohPackageResource::collection(
                UmrohPackage::bookable()
                    ->with(['airline', 'departureAirport'])
                    ->orderBy('departure_date')
                    ->limit(self::FEATURED_PACKAGES)
                    ->get(),
            ),
            'partners' => Airline::query()->orderBy('name')->get(['code', 'name']),
            'searchOptions' => $flightOptions,
            'umrohSearchOptions' => $umrohSearchOptions->handle(),
        ]);
    }
}
