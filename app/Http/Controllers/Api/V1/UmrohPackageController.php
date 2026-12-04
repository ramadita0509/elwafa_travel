<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListUmrohPackagesRequest;
use App\Http\Resources\UmrohPackageResource;
use App\Models\UmrohPackage;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UmrohPackageController extends Controller
{
    public function index(ListUmrohPackagesRequest $request): AnonymousResourceCollection
    {
        return UmrohPackageResource::collection(
            UmrohPackage::bookable()
                ->matchingSearch($request->filters())
                ->with(['airline', 'departureAirport'])
                ->orderBy('departure_date')
                ->paginate(20)
                ->withQueryString(),
        );
    }

    public function show(UmrohPackage $umrohPackage): UmrohPackageResource
    {
        abort_if($umrohPackage->status !== TicketStatus::Active, 404);

        return UmrohPackageResource::make($umrohPackage->load(['airline', 'departureAirport']));
    }
}
