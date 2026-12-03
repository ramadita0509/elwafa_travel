<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class BookingStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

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

        $monthName = now()->translatedFormat('F');

        return [
            Stat::make('Booking hari ini', (clone $today)->count())
                ->description(((clone $today)->sum('adult_count') + (clone $today)->sum('child_count')).' seat ditahan'),
            Stat::make('Menunggu verifikasi', $waiting)
                ->description($waiting > 0 ? 'Bukti transfer perlu dicek' : 'Tidak ada antrean')
                ->color($waiting > 0 ? 'warning' : 'gray'),
            Stat::make("Lunas ({$monthName})", (clone $paidThisMonth)->count())
                ->description(((clone $paidThisMonth)->sum('adult_count') + (clone $paidThisMonth)->sum('child_count')).' seat terjual'),
            Stat::make("Omzet lunas ({$monthName})", 'Rp'.Number::abbreviate((int) (clone $paidThisMonth)->sum('total_price'), precision: 2))
                ->color('success'),
        ];
    }
}
