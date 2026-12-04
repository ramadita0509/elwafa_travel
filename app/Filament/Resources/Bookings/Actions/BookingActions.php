<?php

namespace App\Filament\Resources\Bookings\Actions;

use App\Actions\Bookings\ApproveBookingPayment;
use App\Actions\Bookings\BookingCustomerNotifier;
use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\RejectBookingPayment;
use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

/**
 * Admin actions on a booking, shared by the bookings table and the booking page.
 */
class BookingActions
{
    public static function approve(): Action
    {
        return Action::make('approvePayment')
            ->label('Verifikasi lunas')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Booking $record): bool => in_array($record->status, [BookingStatus::PendingPayment, BookingStatus::WaitingVerification], true))
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record): string => "Verifikasi pembayaran {$record->code}?")
            ->modalDescription(fn (Booking $record): string => 'Pastikan transfer sebesar Rp'.Number::format($record->amountDue(), locale: 'id').' sudah masuk ke rekening.')
            ->modalSubmitActionLabel('Ya, sudah lunas')
            ->action(fn (Booking $record, ApproveBookingPayment $approve) => $approve->handle($record, Auth::user()))
            ->successNotificationTitle('Booking ditandai lunas');
    }

    public static function reject(): Action
    {
        return Action::make('rejectPayment')
            ->label('Tolak bukti')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::WaitingVerification)
            ->modalHeading(fn (Booking $record): string => "Tolak bukti transfer {$record->code}")
            ->modalDescription('Pelanggan diberi waktu '.RejectBookingPayment::REUPLOAD_WINDOW_HOURS.' jam untuk mengunggah bukti yang benar.')
            ->schema([
                Textarea::make('reason')
                    ->label('Alasan penolakan')
                    ->placeholder('Contoh: nominal tidak sesuai, transfer belum masuk')
                    ->required()
                    ->maxLength(255),
            ])
            ->action(fn (Booking $record, array $data, RejectBookingPayment $reject) => $reject->handle($record, Auth::user(), $data['reason']))
            ->successNotificationTitle('Bukti transfer ditolak');
    }

    public static function cancel(): Action
    {
        return Action::make('cancelBooking')
            ->label('Batalkan')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('gray')
            ->visible(fn (Booking $record): bool => $record->status->holdsSeats())
            ->requiresConfirmation()
            ->modalHeading(fn (Booking $record): string => "Batalkan booking {$record->code}?")
            ->modalDescription(fn (Booking $record): string => "{$record->seatCount()} seat akan dikembalikan ke stok.")
            ->action(function (Booking $record, CancelBooking $cancel, BookingCustomerNotifier $customerNotifier): void {
                $cancelledBooking = $cancel->handle($record);

                if ($cancelledBooking->status === BookingStatus::Cancelled) {
                    $customerNotifier->notify(
                        $cancelledBooking,
                        'Pesanan dibatalkan',
                        "Pesanan {$cancelledBooking->code} telah dibatalkan oleh admin. Hubungi kami jika Anda memerlukan bantuan.",
                        "Pesanan {$cancelledBooking->code} dibatalkan",
                    );
                }
            })
            ->successNotificationTitle('Booking dibatalkan');
    }

    public static function editInvoiceNumber(): Action
    {
        return Action::make('editInvoiceNumber')
            ->label('Edit no. invoice')
            ->icon(Heroicon::OutlinedDocumentText)
            ->color('gray')
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Paid)
            ->modalHeading(fn (Booking $record): string => "Edit nomor invoice {$record->code}")
            ->fillForm(fn (Booking $record): array => ['invoice_number' => $record->invoice_number])
            ->schema([
                TextInput::make('invoice_number')
                    ->label('Nomor invoice')
                    ->required()
                    ->maxLength(50)
                    ->unique(Booking::class, 'invoice_number', ignoreRecord: true),
            ])
            ->action(function (Booking $record, array $data, BookingCustomerNotifier $customerNotifier): void {
                $invoiceNumber = trim((string) $data['invoice_number']);

                if ($invoiceNumber === $record->invoice_number) {
                    return;
                }

                $record->update(['invoice_number' => $invoiceNumber]);
                $customerNotifier->notify(
                    $record,
                    'Nomor invoice diperbarui',
                    "Nomor invoice untuk pesanan {$record->code} telah diperbarui menjadi {$invoiceNumber}.",
                    "Nomor invoice pesanan {$record->code} diperbarui",
                );
            })
            ->successNotificationTitle('Nomor invoice diperbarui');
    }

    public static function viewInvoice(): Action
    {
        return Action::make('viewInvoice')
            ->label('Lihat invoice')
            ->icon(Heroicon::OutlinedDocumentText)
            ->visible(fn (Booking $record): bool => $record->status === BookingStatus::Paid)
            ->url(fn (Booking $record): string => route('admin.invoices.show', $record));
    }
}
