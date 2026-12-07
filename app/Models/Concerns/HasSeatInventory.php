<?php

namespace App\Models\Concerns;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Shared seat stock behaviour for products sold by seat.
 *
 * @property int $total_seats
 * @property int $booked_seats
 * @property TicketStatus $status
 * @property Carbon $departure_date
 */
trait HasSeatInventory
{
    /**
     * SQL condition: enough seats left for at least one person, or for the minimum group size.
     */
    public const string HAS_SEATS_FOR_MINIMUM_GROUP = 'total_seats - booked_seats >= coalesce(min_pax, 1)';

    public function availableSeats(): int
    {
        return max(0, $this->total_seats - $this->booked_seats);
    }

    /**
     * Whether customers may book this product right now.
     */
    public function isBookable(): bool
    {
        return $this->status === TicketStatus::Active
            && ! $this->departure_date->isBefore(today())
            && ! $this->isSoldOut();
    }

    /**
     * Products that customers may currently book: active, departing today or later, with seats left.
     */
    #[Scope]
    protected function bookable(Builder $query): Builder
    {
        return $query
            ->where('status', TicketStatus::Active)
            ->whereDate('departure_date', '>=', today())
            ->whereRaw(self::HAS_SEATS_FOR_MINIMUM_GROUP);
    }

    /**
     * Products shown in search results: active and departing today or later, sold out ones included.
     */
    #[Scope]
    protected function searchable(Builder $query): Builder
    {
        return $query
            ->where('status', TicketStatus::Active)
            ->whereDate('departure_date', '>=', today());
    }

    /**
     * No seats left, or fewer seats left than the smallest group allowed to book.
     */
    public function isSoldOut(): bool
    {
        return $this->availableSeats() < max(1, (int) $this->min_pax);
    }

    /**
     * Products departing in the given "YYYY-MM" month; no constraint when the month is empty.
     */
    #[Scope]
    protected function departingInMonth(Builder $query, ?string $month): Builder
    {
        if ($month === null || $month === '') {
            return $query;
        }

        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();

        return $query->departingBetween($start->toDateString(), $start->copy()->endOfMonth()->toDateString());
    }

    /**
     * Products departing between two "YYYY-MM-DD" dates, inclusive; an empty end leaves that side open.
     */
    #[Scope]
    protected function departingBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $query, string $from) => $query->whereDate('departure_date', '>=', $from))
            ->when($to, fn (Builder $query, string $to) => $query->whereDate('departure_date', '<=', $to));
    }

    /**
     * Products with room for at least the given number of seats; no constraint when empty.
     */
    #[Scope]
    protected function withSeatsFor(Builder $query, int|string|null $seats): Builder
    {
        if ($seats === null || $seats === '') {
            return $query;
        }

        return $query->where(fn (Builder $query) => $query
            ->whereRaw('total_seats - booked_seats >= ?', [(int) $seats])
            ->orWhereRaw('not ('.self::HAS_SEATS_FOR_MINIMUM_GROUP.')'));
    }
}
