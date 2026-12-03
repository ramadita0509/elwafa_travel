<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Status sebuah booking.
 */
enum BookingStatus: string implements HasColor, HasLabel
{
    case PendingPayment = 'pending_payment';
    case WaitingVerification = 'waiting_verification';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::WaitingVerification => 'Menunggu Verifikasi',
            self::Paid => 'Lunas',
            self::Cancelled => 'Dibatalkan',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::WaitingVerification => 'info',
            self::Paid => 'success',
            self::Cancelled => 'danger',
            self::Expired => 'gray',
        };
    }

    /**
     * Whether a booking in this status still holds its seats.
     */
    public function holdsSeats(): bool
    {
        return in_array($this, [self::PendingPayment, self::WaitingVerification, self::Paid], true);
    }
}
