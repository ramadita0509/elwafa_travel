<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Filament\Resources\FlightTickets\FlightTicketResource;
use App\Filament\Resources\UmrohPackages\UmrohPackageResource;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * The next flights and umroh packages to depart, with how full each one is.
 */
class UpcomingDepartures extends Widget
{
    public const int LIMIT = 6;

    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.upcoming-departures';

    /**
     * @return Collection<int, array{name: string, detail: string, sold: int, total: int, percent: int, url: string}>
     */
    public function departures(): Collection
    {
        /** @var EloquentCollection<int, FlightTicket> $upcomingFlights */
        $upcomingFlights = FlightTicket::query()
            ->with('airline')
            ->where('status', TicketStatus::Active)
            ->whereDate('departure_date', '>=', today())
            ->orderBy('departure_date')
            ->limit(self::LIMIT)
            ->get();

        /** @var EloquentCollection<int, UmrohPackage> $upcomingPackages */
        $upcomingPackages = UmrohPackage::query()
            ->where('status', TicketStatus::Active)
            ->whereDate('departure_date', '>=', today())
            ->orderBy('departure_date')
            ->limit(self::LIMIT)
            ->get();

        $flights = $upcomingFlights->map(fn (FlightTicket $ticket): array => [
            'date' => $ticket->departure_date,
            'name' => "{$ticket->airline->name} · {$ticket->routeLabel()}",
            'detail' => $ticket->departure_date->translatedFormat('j M Y')." · PNR {$ticket->pnr}",
            'sold' => $ticket->booked_seats,
            'total' => $ticket->total_seats,
            'url' => FlightTicketResource::getUrl('edit', ['record' => $ticket]),
        ]);

        $packages = $upcomingPackages->map(fn (UmrohPackage $package): array => [
            'date' => $package->departure_date,
            'name' => $package->name,
            'detail' => $package->departure_date->translatedFormat('j M Y')." · Umroh {$package->duration_days} hari",
            'sold' => $package->booked_seats,
            'total' => $package->total_seats,
            'url' => UmrohPackageResource::getUrl('edit', ['record' => $package]),
        ]);

        return $flights->concat($packages)
            ->sortBy('date')
            ->take(self::LIMIT)
            ->map(fn (array $row): array => [
                ...collect($row)->except('date')->all(),
                'percent' => $row['total'] > 0 ? min(100, (int) round($row['sold'] / $row['total'] * 100)) : 0,
            ])
            ->values();
    }
}
