<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckBookingRequest;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lets anyone holding a booking code and the WhatsApp number it was booked with see its status,
 * without signing in. The match is kept in the session so the number never appears in a URL.
 */
class BookingCheckController extends Controller
{
    private const string SESSION_KEY = 'checked_bookings';

    public function store(CheckBookingRequest $request): RedirectResponse
    {
        $booking = Booking::where('code', strtoupper(trim($request->validated('code'))))->first();

        if ($booking === null || self::normalizePhone($booking->contact_phone) !== self::normalizePhone($request->validated('phone'))) {
            return back()->withErrors(['code' => 'Booking tidak ditemukan. Periksa lagi kode booking dan nomor WhatsApp.']);
        }

        $request->session()->push(self::SESSION_KEY, $booking->id);

        return to_route('bookings.check.show', $booking);
    }

    public function show(Request $request, Booking $booking): Response|RedirectResponse
    {
        if ($request->user()?->can('view', $booking)) {
            return to_route('bookings.show', $booking);
        }

        abort_unless(in_array($booking->id, $request->session()->get(self::SESSION_KEY, []), true), 404);

        $booking->load('bookable.airline');

        return Inertia::render('Bookings/Check', [
            'booking' => [
                'code' => $booking->code,
                'status' => ['value' => $booking->status->value, 'label' => $booking->status->getLabel()],
                'product' => $booking->bookable === null ? null : [
                    'title' => $booking->productLabel(),
                    'departure_date' => $booking->bookable->departure_date->toDateString(),
                ],
                'passenger_count' => $booking->adult_count + $booking->child_count + $booking->infant_count,
                'amount_due' => $booking->amountDue(),
                'expires_at' => $booking->expires_at?->toIso8601String(),
                'paid_at' => $booking->paid_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Compare numbers by their digits, treating the +62 country code like a leading 0.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        return str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
    }
}
