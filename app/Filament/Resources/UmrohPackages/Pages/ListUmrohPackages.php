<?php

namespace App\Filament\Resources\UmrohPackages\Pages;

use App\Enums\TicketStatus;
use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Actions\MassEditBulkAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\UmrohPackages\UmrohPackageResource;
use App\Models\UmrohPackage;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ListUmrohPackages extends ListRecords
{
    use SearchesManyTerms;

    protected static string $resource = UmrohPackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Paket Umroh', static::exportColumns(), dateColumn: 'departure_date', dateLabel: 'Tanggal berangkat'),
            CreateAction::make(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Paket Umroh', static::exportColumns()),
                MassEditBulkAction::make([
                    Select::make('status')->label('Status')->options(TicketStatus::class)->placeholder('Tidak diubah'),
                    TextInput::make('total_seats')->label('Jumlah seat')->integer()->minValue(1),
                    TextInput::make('down_payment')->label('Uang muka (DP)')->prefix('Rp')->integer()->minValue(0),
                    TextInput::make('price_quad')->label('Harga Quad (ber-4)')->prefix('Rp')->integer()->minValue(1),
                    TextInput::make('price_triple')->label('Harga Triple (ber-3)')->prefix('Rp')->integer()->minValue(1),
                    TextInput::make('price_double')->label('Harga Double (ber-2)')->prefix('Rp')->integer()->minValue(1),
                    DatePicker::make('payment_deadline')->label('Batas pelunasan')->native(false)->displayFormat('d/m/Y'),
                ], MassEditBulkAction::keepBookedSeats('name')),
                DeleteBulkAction::make(),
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
            'Kode' => fn (UmrohPackage $record): string => $record->code,
            'Paket' => fn (UmrohPackage $record): string => $record->name,
            'Durasi (hari)' => fn (UmrohPackage $record): int => $record->duration_days,
            'Berangkat' => fn (UmrohPackage $record): string => $record->departure_date->translatedFormat('d M Y'),
            'Pulang' => fn (UmrohPackage $record): string => $record->return_date->translatedFormat('d M Y'),
            'Maskapai' => fn (UmrohPackage $record): ?string => $record->airline?->name,
            'Bandara asal' => fn (UmrohPackage $record): string => $record->departure_airport_code,
            'Seat terjual' => fn (UmrohPackage $record): int => $record->booked_seats,
            'Total seat' => fn (UmrohPackage $record): int => $record->total_seats,
            'Sisa seat' => fn (UmrohPackage $record): int => $record->availableSeats(),
            'Harga Quad (Rp)' => fn (UmrohPackage $record): int => (int) $record->price_quad,
            'Status' => fn (UmrohPackage $record): string => $record->status->getLabel(),
        ];
    }
}
