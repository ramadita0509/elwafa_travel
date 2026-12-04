<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Admins manage every booking from the admin panel; customers only see and act on their own.
 */
class BookingPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Another customer's booking answers as missing, so booking codes cannot be probed.
     */
    public function view(User $user, Booking $booking): Response
    {
        return $booking->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Booking $booking): bool
    {
        return false;
    }

    public function delete(User $user, Booking $booking): bool
    {
        return false;
    }

    public function uploadPaymentProof(User $user, Booking $booking): Response
    {
        if ($booking->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $booking->acceptsPaymentProof()
            ? Response::allow()
            : Response::deny('Booking ini sudah tidak menerima bukti transfer.');
    }

    public function cancel(User $user, Booking $booking): Response
    {
        if ($booking->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $booking->status === BookingStatus::PendingPayment
            ? Response::allow()
            : Response::deny('Booking ini tidak bisa dibatalkan lagi.');
    }
}
