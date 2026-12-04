<?php

namespace App\Models\Concerns;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Shared seat stock behaviour for products sold by seat (flight tickets and umroh packages).
 *
 * @property int $total_seats
 * @property int $booked_seats
 * @property TicketStatus $status
 * @property Carbon $departure_date
 */
trait HasSeatInventory
{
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
            && $this->availableSeats() > 0;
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
            ->whereColumn('booked_seats', '<', 'total_seats');
    }
}
