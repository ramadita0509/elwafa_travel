<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\PaymentProofStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\PaymentProof;
use App\Models\User;
use App\Notifications\PaymentProofSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * A customer uploads a bank transfer receipt; the booking then waits for an admin to verify it.
 */
class SubmitPaymentProof
{
    public const string DISK = 'local';

    public function handle(Booking $booking, UploadedFile $receipt, string $senderBank, string $senderName): PaymentProof
    {
        $path = $receipt->store('payment-proofs', self::DISK);

        try {
            $proof = DB::transaction(function () use ($booking, $path, $senderBank, $senderName): PaymentProof {
                $booking = Booking::whereKey($booking->getKey())->lockForUpdate()->firstOrFail();

                if (! $booking->acceptsPaymentProof()) {
                    throw ValidationException::withMessages(['receipt' => 'Booking ini sudah tidak menerima bukti transfer.']);
                }

                $proof = $booking->paymentProofs()->create([
                    'file_path' => $path,
                    'sender_bank' => $senderBank,
                    'sender_name' => $senderName,
                    'status' => PaymentProofStatus::Pending,
                ]);

                $booking->update(['status' => BookingStatus::WaitingVerification]);

                return $proof;
            });
        } catch (\Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }

        $this->notifyAdmins($proof);

        return $proof;
    }

    private function notifyAdmins(PaymentProof $proof): void
    {
        $admins = User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::SuperAdmin])
            ->get();

        rescue(fn () => Notification::send($admins, new PaymentProofSubmitted($proof)));
    }
}
