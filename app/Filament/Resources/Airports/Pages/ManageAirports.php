<?php

namespace App\Filament\Resources\Airports\Pages;

use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\Airports\AirportResource;
use App\Models\Airport;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ManageAirports extends ManageRecords
{
    use SearchesManyTerms;

    protected static string $resource = AirportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Bandara', static::exportColumns(), dateLabel: 'Tanggal ditambahkan'),
            CreateAction::make(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Bandara', static::exportColumns()),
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
            'Kode' => fn (Airport $record): string => $record->code,
            'Kota' => fn (Airport $record): string => $record->city,
            'Nama' => fn (Airport $record): string => $record->name,
        ];
    }
}
