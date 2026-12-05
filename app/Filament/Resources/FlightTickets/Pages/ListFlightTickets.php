<?php

namespace App\Filament\Resources\FlightTickets\Pages;

use App\Enums\TicketStatus;
use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Actions\MassEditBulkAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\FlightTickets\FlightTicketResource;
use App\Models\FlightTicket;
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

class ListFlightTickets extends ListRecords
{
    use SearchesManyTerms;

    protected static string $resource = FlightTicketResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Tiket Pesawat', static::exportColumns(), dateColumn: 'departure_date', dateLabel: 'Tanggal berangkat'),
            CreateAction::make(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Tiket Pesawat', static::exportColumns()),
                MassEditBulkAction::make([
                    Select::make('status')->label('Status')->options(TicketStatus::class)->placeholder('Tidak diubah'),
                    TextInput::make('total_seats')->label('Jumlah seat')->integer()->minValue(1),
                    TextInput::make('baggage_kg')->label('Bagasi')->suffix('kg')->integer()->minValue(0),
                    TextInput::make('price_adult')->label('Harga dewasa')->prefix('Rp')->integer()->minValue(1),
                    TextInput::make('price_child')->label('Harga anak')->prefix('Rp')->integer()->minValue(0),
                    TextInput::make('price_infant')->label('Harga bayi')->prefix('Rp')->integer()->minValue(0),
                    DatePicker::make('payment_deadline')->label('Batas pelunasan')->native(false)->displayFormat('d/m/Y'),
                ], MassEditBulkAction::keepBookedSeats('pnr')),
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
            'PNR' => fn (FlightTicket $record): string => $record->pnr,
            'Maskapai' => fn (FlightTicket $record): ?string => $record->airline?->name,
            'No. penerbangan' => fn (FlightTicket $record): string => $record->departure_flight_number,
            'Rute' => fn (FlightTicket $record): string => $record->routeLabel(),
            'Transit' => fn (FlightTicket $record): string => $record->transit ?: 'Langsung',
            'Berangkat' => fn (FlightTicket $record): string => $record->departure_date->translatedFormat('d M Y').' '.substr($record->departure_time, 0, 5),
            'Tipe' => fn (FlightTicket $record): string => $record->trip_type->getLabel(),
            'Pulang' => fn (FlightTicket $record): ?string => $record->return_date?->translatedFormat('d M Y'),
            'Seat terjual' => fn (FlightTicket $record): int => $record->booked_seats,
            'Total seat' => fn (FlightTicket $record): int => $record->total_seats,
            'Sisa seat' => fn (FlightTicket $record): int => $record->availableSeats(),
            'Harga dewasa (Rp)' => fn (FlightTicket $record): int => (int) $record->price_adult,
            'Status' => fn (FlightTicket $record): string => $record->status->getLabel(),
        ];
    }
}
