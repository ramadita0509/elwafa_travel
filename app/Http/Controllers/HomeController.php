<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\FlightSearchOptions;
use App\Actions\Catalog\UmrohSearchOptions;
use App\Http\Resources\FlightTicketResource;
use App\Http\Resources\UmrohPackageResource;
use App\Models\Airline;
use App\Models\FlightTicket;
use App\Models\PromoBanner;
use App\Models\UmrohPackage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public const int FEATURED_TICKETS = 8;

    public function __invoke(Request $request, FlightSearchOptions $flightSearchOptions, UmrohSearchOptions $umrohSearchOptions): Response
    {
        $flightOptions = $flightSearchOptions->handle();
        $availableMonths = collect($flightOptions['months'])->pluck('value');

        $selectedMonth = $availableMonths->contains($request->query('bulan'))
            ? $request->query('bulan')
            : $availableMonths->first();

        return Inertia::render('Home', [
            'selectedMonth' => $selectedMonth,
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
                    ->limit(3)
                    ->get(),
            ),
            'promoBanners' => PromoBanner::active()->get()->map(fn (PromoBanner $banner): array => [
                'id' => $banner->id,
                'title' => $banner->title,
                'image_url' => $banner->imageUrl(),
                'link_url' => $banner->link_url,
            ]),
            'partners' => Airline::query()->whereHas('flightTickets')->orWhereHas('umrohPackages')->orderBy('name')->get(['code', 'name']),
            'searchOptions' => $flightOptions,
            'umrohSearchOptions' => $umrohSearchOptions->handle(),
        ]);
    }
}
