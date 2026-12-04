<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Resources\UmrohPackageResource;
use App\Models\UmrohPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class UmrohPackageController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $packages = UmrohPackage::bookable()
            ->with(['airline', 'departureAirport'])
            ->when($filters['month'] ?? null, function ($query, string $month) {
                $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

                return $query->whereBetween('departure_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->orderBy('departure_date')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('UmrohPackages/Index', [
            'packages' => UmrohPackageResource::collection($packages),
            'filters' => (object) $filters,
            'months' => FlightTicketController::monthOptions(UmrohPackage::bookable()->pluck('departure_date')),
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
