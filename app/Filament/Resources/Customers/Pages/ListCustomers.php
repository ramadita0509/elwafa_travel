<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ListCustomers extends ListRecords
{
    use SearchesManyTerms;

    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Pelanggan', static::exportColumns(), dateLabel: 'Tanggal daftar'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Pelanggan', static::exportColumns()),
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
            'Nama' => fn (Customer $record): string => $record->name,
            'Email' => fn (Customer $record): string => $record->email,
            'WhatsApp' => fn (Customer $record): ?string => $record->phone,
            'Email terverifikasi' => fn (Customer $record): string => $record->hasVerifiedEmail() ? 'Ya' : 'Belum',
            'Terdaftar' => fn (Customer $record): string => $record->created_at->translatedFormat('d M Y'),
        ];
    }
}
