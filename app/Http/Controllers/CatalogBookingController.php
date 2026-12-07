<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CreateBooking;
use App\Actions\Catalog\CatalogListing;
use App\Http\Requests\StoreCatalogBookingRequest;
use App\Models\CatalogProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Books a Tiket Group, Paket LA or Visa product, paid by bank transfer like a flight ticket.
 */
class CatalogBookingController extends Controller
{
    public function create(Request $request, CatalogProduct $catalogProduct, CatalogListing $listing): Response
    {
        abort_unless($catalogProduct->is_active, 404);

        return Inertia::render('Catalog/Book', [
            'product' => $listing->present($catalogProduct),
            'typeLabel' => $catalogProduct->type->getLabel(),
            'pax' => max($catalogProduct->min_pax, $request->integer('pax')),
            'maxPax' => StoreCatalogBookingRequest::MAX_PAX,
            'contact' => FlightBookingController::contactDefaults($request),
        ]);
    }

    public function store(StoreCatalogBookingRequest $request, CatalogProduct $catalogProduct, CreateBooking $createBooking): RedirectResponse
    {
        $booking = $createBooking->handle(
            $request->user(),
            $catalogProduct,
            $request->contact(),
            $request->passengers(),
        );

        return to_route('bookings.show', $booking)->with('success', 'Booking berhasil dibuat. Silakan transfer sesuai nominal di bawah.');
    }
}
