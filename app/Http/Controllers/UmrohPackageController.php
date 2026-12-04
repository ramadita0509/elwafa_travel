<?php

namespace App\Http\Controllers;

use App\Actions\Catalog\FlightSearchOptions;
use App\Enums\TicketStatus;
use App\Http\Requests\ListUmrohPackagesRequest;
use App\Http\Resources\UmrohPackageResource;
use App\Models\UmrohPackage;
use Inertia\Inertia;
use Inertia\Response;

class UmrohPackageController extends Controller
{
    public function index(ListUmrohPackagesRequest $request): Response
    {
        $packages = UmrohPackage::bookable()
            ->matchingSearch($request->filters())
            ->with(['airline', 'departureAirport'])
            ->orderBy('departure_date')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('UmrohPackages/Index', [
            'packages' => UmrohPackageResource::collection($packages),
            'filters' => (object) $request->filters(),
            'months' => FlightSearchOptions::months(UmrohPackage::bookable()->pluck('departure_date')),
        ]);
    }

    public function show(UmrohPackage $umrohPackage): Response
    {
        abort_if($umrohPackage->status !== TicketStatus::Active, 404);

        $umrohPackage->load(['airline', 'departureAirport']);

        return Inertia::render('UmrohPackages/Show', [
            'umrohPackage' => UmrohPackageResource::make($umrohPackage)->resolve(),
        ]);
    }
}
