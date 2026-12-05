<?php

namespace App\Filament\Resources\Airlines\Pages;

use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\Airlines\AirlineResource;
use App\Models\Airline;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ManageAirlines extends ManageRecords
{
    use SearchesManyTerms;

    protected static string $resource = AirlineResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Maskapai', static::exportColumns(), dateLabel: 'Tanggal ditambahkan'),
            CreateAction::make(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Maskapai', static::exportColumns()),
            ]),
        ]);
    }

    /**
     * Columns of both the Export button and "Export yang dipilih".
     *
     * @return array<string, Closure(Model): (string|int|float|null)>
     */
    public static function exportColumns(): array
    {
        return [
            'Kode' => fn (Airline $record): string => $record->code,
            'Nama' => fn (Airline $record): string => $record->name,
            'Tiket' => fn (Airline $record): int => (int) $record->flight_tickets_count,
            'Paket umroh' => fn (Airline $record): int => (int) $record->umroh_packages_count,
        ];
    }
}
