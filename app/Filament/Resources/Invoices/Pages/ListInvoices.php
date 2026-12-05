<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Actions\ExportRecordsAction;
use App\Filament\Concerns\SearchesManyTerms;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ListInvoices extends ListRecords
{
    use SearchesManyTerms;

    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportRecordsAction::make('Invoice', static::exportColumns(), dateColumn: 'issued_at', dateLabel: 'Tanggal terbit'),
            CreateAction::make()
                ->label('Buat invoice')
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    public function table(Table $table): Table
    {
        return $table->toolbarActions([
            BulkActionGroup::make([
                ExportRecordsAction::bulk('Invoice', static::exportColumns()),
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
            'No. invoice' => fn (Invoice $record): string => $record->invoice_number,
            'Kode booking' => fn (Invoice $record): string => $record->booking?->code ?? 'Invoice manual',
            'Ditagihkan kepada' => fn (Invoice $record): string => $record->billing_name,
            'WhatsApp' => fn (Invoice $record): ?string => $record->billing_phone,
            'Email' => fn (Invoice $record): ?string => $record->billing_email,
            'Jumlah (Rp)' => fn (Invoice $record): int => $record->totalAmount(),
            'Diterbitkan' => fn (Invoice $record): ?string => $record->issued_at?->translatedFormat('d M Y H:i'),
            'Status' => fn (Invoice $record): string => $record->isVoided() ? 'Void' : 'Aktif',
        ];
    }
}
