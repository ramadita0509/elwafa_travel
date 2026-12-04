<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

/**
 * The admin home: today's activity, the payment-verification queue and seat occupancy.
 */
class Dashboard extends BaseDashboard
{
    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Dashboard';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getSubheading(): ?string
    {
        return now()->translatedFormat('l, j F Y').' · ringkasan penjualan & verifikasi';
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import Excel')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->url(ImportInventory::getUrl()),
        ];
    }
}
