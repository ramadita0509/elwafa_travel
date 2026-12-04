<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Enums\TicketStatus;
use App\Models\Booking;
use App\Models\FlightTicket;
use App\Models\UmrohPackage;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BookingStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '60s';

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $today = Booking::query()->whereDate('created_at', today());
        $waiting = Booking::where('status', BookingStatus::WaitingVerification)->count();
        $paidThisMonth = Booking::query()
            ->where('status', BookingStatus::Paid)
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()]);
        $seats = $this->seatsDepartingThisMonth();
        $monthName = now()->translatedFormat('M');

        return [
            Stat::make('Booking hari ini', (clone $today)->count())
                ->description(((clone $today)->sum('adult_count') + (clone $today)->sum('child_count')).' penumpang'),
            Stat::make('Menunggu verifikasi', $waiting)
                ->description($waiting > 0 ? 'Bukti transfer perlu dicek' : 'Tidak ada antrean')
                ->extraAttributes(['class' => $waiting > 0 ? 'elwafa-stat-attention' : '']),
            Stat::make("Seat terjual ({$monthName})", "{$seats['sold']} / {$seats['total']}")
                ->description('Okupansi '.($seats['total'] > 0 ? (int) round($seats['sold'] / $seats['total'] * 100) : 0).'%'),
            Stat::make("Omzet lunas ({$monthName})", self::shortRupiah((int) (clone $paidThisMonth)->sum('total_price')))
                ->description('dari '.(clone $paidThisMonth)->count().' booking'),
        ];
    }

    /**
     * Seats sold against seats offered on active flights and packages departing this month.
     *
     * @return array{sold: int, total: int}
     */
    private function seatsDepartingThisMonth(): array
    {
        $sold = 0;
        $total = 0;

        foreach ([FlightTicket::class, UmrohPackage::class] as $model) {
            $row = $model::query()
                ->where('status', TicketStatus::Active)
                ->whereBetween('departure_date', [now()->startOfMonth(), now()->endOfMonth()])
                ->selectRaw('coalesce(sum(booked_seats), 0) as sold, coalesce(sum(total_seats), 0) as total')
                ->toBase()
                ->first();

            $sold += (int) $row->sold;
            $total += (int) $row->total;
        }

        return ['sold' => $sold, 'total' => $total];
    }

    /**
     * Rupiah in the short form the dashboard uses: Rp850 rb, Rp48,5 jt, Rp1,93 M.
     */
    public static function shortRupiah(int $amount): string
    {
        return match (true) {
            $amount >= 1_000_000_000 => 'Rp'.number_format($amount / 1_000_000_000, 2, ',', '.').' M',
            $amount >= 1_000_000 => 'Rp'.number_format($amount / 1_000_000, 1, ',', '.').' jt',
            $amount >= 1_000 => 'Rp'.number_format($amount / 1_000, 0, ',', '.').' rb',
            default => 'Rp'.number_format($amount, 0, ',', '.'),
        };
    }
}
