<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Actions\Bookings\BookingCustomerNotifier;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('booking'))
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('No. invoice')
                    ->copyable()
                    ->weight('bold')
                    ->searchable(),
                TextColumn::make('billing_name')
                    ->label('Ditagihkan kepada')
                    ->description(fn (Invoice $record): string => $record->booking?->code ?? 'Invoice manual')
                    ->searchable(),
                TextColumn::make('items')
                    ->label('Jumlah')
                    ->state(fn (Invoice $record): string => 'Rp'.number_format($record->totalAmount(), 0, ',', '.'))
                    ->alignEnd(),
                TextColumn::make('issued_at')
                    ->label('Diterbitkan')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                TextColumn::make('voided_at')
                    ->label('Status')
                    ->state(fn (Invoice $record): string => $record->isVoided() ? 'Void' : 'Aktif')
                    ->badge()
                    ->color(fn (Invoice $record): string => $record->isVoided() ? 'danger' : 'success'),
            ])
            ->recordActions([
                Action::make('viewInvoice')
                    ->label('Lihat invoice')
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (Invoice $record): string => route('admin.invoices.show', ['invoice' => $record->invoice_number])),
                EditAction::make()
                    ->label('Edit')
                    ->visible(fn (Invoice $record): bool => ! $record->isVoided()),
                Action::make('voidInvoice')
                    ->label('Batalkan invoice')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (Invoice $record): bool => ! $record->isVoided())
                    ->requiresConfirmation()
                    ->modalHeading(fn (Invoice $record): string => "Void invoice {$record->invoice_number}?")
                    ->modalDescription('Invoice akan tetap tersimpan sebagai riwayat. Nomor invoice tidak dapat digunakan kembali.')
                    ->action(function (Invoice $record, BookingCustomerNotifier $customerNotifier): void {
                        $invoice = DB::transaction(function () use ($record): Invoice {
                            $invoice = Invoice::query()
                                ->whereKey($record->getKey())
                                ->lockForUpdate()
                                ->firstOrFail();

                            if ($invoice->isVoided()) {
                                throw ValidationException::withMessages([
                                    'record' => 'Invoice ini sudah di-void.',
                                ]);
                            }

                            $invoice->update(['voided_at' => now()]);
                            $invoice->syncBookingSnapshot();

                            return $invoice->load('booking');
                        });

                        if ($invoice->booking !== null) {
                            $customerNotifier->notify(
                                $invoice->booking,
                                'Invoice dibatalkan',
                                "Invoice {$invoice->invoice_number} telah dibatalkan oleh admin.",
                                "Invoice {$invoice->invoice_number} dibatalkan",
                                $invoice->billing_email,
                            );
                        }
                    })
                    ->successNotificationTitle('Invoice di-void'),
            ]);
    }
}
