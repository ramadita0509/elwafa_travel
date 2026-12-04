<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Resources\FlightTicketResource;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\FlightTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class FlightTicketController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'origin' => ['nullable', 'string', 'size:3'],
            'destination' => ['nullable', 'string', 'size:3'],
            'month' => ['nullable', 'date_format:Y-m'],
            'airline' => ['nullable', 'string', 'max:3'],
        ]);

        $tickets = FlightTicket::bookable()
            ->with(['airline', 'originAirport', 'destinationAirport'])
            ->when($filters['origin'] ?? null, fn ($query, string $origin) => $query->where('origin_code', strtoupper($origin)))
            ->when($filters['destination'] ?? null, fn ($query, string $destination) => $query->where('destination_code', strtoupper($destination)))
            ->when($filters['airline'] ?? null, fn ($query, string $airline) => $query->whereRelation('airline', 'code', strtoupper($airline)))
            ->when($filters['month'] ?? null, function ($query, string $month) {
                $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

                return $query->whereBetween('departure_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
            })
            ->orderBy('departure_date')
            ->orderBy('departure_time')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('FlightTickets/Index', [
            'tickets' => FlightTicketResource::collection($tickets),
            'filters' => (object) $filters,
            'searchOptions' => self::searchOptions(),
        ]);
    }

    public function show(FlightTicket $flightTicket): Response
    {
        abort_if($flightTicket->status !== TicketStatus::Active, 404);

        $flightTicket->load(['airline', 'originAirport', 'destinationAirport']);

        return Inertia::render('FlightTickets/Show', [
            'ticket' => FlightTicketResource::make($flightTicket)->resolve(),
        ]);
    }

    /**
     * The origins, destinations, airlines and months that currently have bookable tickets.
     *
     * @return array{origins: list<array{code: string, label: string}>, destinations: list<array{code: string, label: string}>, airlines: list<array{code: string, label: string}>, months: list<array{value: string, label: string}>}
     */
    public static function searchOptions(): array
    {
        $tickets = FlightTicket::bookable()->get(['origin_code', 'destination_code', 'airline_id', 'departure_date']);
        $airports = Airport::whereIn('code', $tickets->pluck('origin_code')->merge($tickets->pluck('destination_code'))->unique())->get()->keyBy('code');

        $airportOptions = fn (string $column): array => $tickets->pluck($column)->unique()->sort()
            ->map(fn (string $code): array => [
                'code' => $code,
                'label' => $airports->has($code) ? "{$airports[$code]->city} ({$code})" : $code,
            ])
            ->values()
            ->all();

        return [
            'origins' => $airportOptions('origin_code'),
            'destinations' => $airportOptions('destination_code'),
            'airlines' => Airline::whereIn('id', $tickets->pluck('airline_id')->unique())->orderBy('name')->get()
                ->map(fn (Airline $airline): array => ['code' => $airline->code, 'label' => $airline->name])
                ->all(),
            'months' => self::monthOptions($tickets->pluck('departure_date')),
        ];
    }

    /**
     * @param  Collection<int, Carbon>  $dates
     * @return list<array{value: string, label: string}>
     */
    public static function monthOptions(Collection $dates): array
    {
        return $dates
            ->map(fn (Carbon $date): string => $date->format('Y-m'))
            ->unique()
            ->sort()
            ->map(fn (string $month): array => [
                'value' => $month,
                'label' => Carbon::createFromFormat('Y-m', $month)->locale('id')->translatedFormat('F Y'),
            ])
            ->values()
            ->all();
    }
}
