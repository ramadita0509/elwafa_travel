<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Actions\Bookings\BookingCustomerNotifier;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditInvoice extends EditRecord
{
    protected static string $resource = InvoiceResource::class;

    protected ?bool $hasDatabaseTransactions = false;

    protected BookingCustomerNotifier $customerNotifier;

    public function boot(BookingCustomerNotifier $customerNotifier): void
    {
        $this->customerNotifier = $customerNotifier;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Invoice {
            $invoice = Invoice::query()
                ->whereKey($record->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->isVoided()) {
                throw ValidationException::withMessages([
                    'record' => 'Invoice yang sudah di-void tidak dapat diedit.',
                ]);
            }

            $invoice->update($data);
            $invoice->syncBookingSnapshot();

            return $invoice->refresh();
        });
    }

    protected function afterSave(): void
    {
        $invoice = $this->getRecord()->refresh()->load('booking');
        $booking = $invoice->booking;

        if ($booking === null) {
            return;
        }

        $this->customerNotifier->notify(
            $booking,
            'Invoice diperbarui',
            "Invoice {$invoice->invoice_number} telah diperbarui oleh admin.",
            "Invoice {$invoice->invoice_number} diperbarui",
            $invoice->billing_email,
        );
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Invoice diperbarui';
    }
}
