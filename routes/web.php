<?php

use App\Http\Controllers\BookingCheckController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\FlightBookingController;
use App\Http\Controllers\FlightTicketController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\UmrohBookingController;
use App\Http\Controllers\UmrohPackageController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/tiket-pesawat', [FlightTicketController::class, 'index'])->name('flight-tickets.index');
Route::get('/tiket-pesawat/{flightTicket}', [FlightTicketController::class, 'show'])->name('flight-tickets.show');
Route::get('/paket-umroh', [UmrohPackageController::class, 'index'])->name('umroh-packages.index');
Route::get('/paket-umroh/{umrohPackage}', [UmrohPackageController::class, 'show'])->name('umroh-packages.show');
Route::post('/cek-booking', [BookingCheckController::class, 'store'])->middleware('throttle:booking-check')->name('bookings.check');
Route::get('/cek-booking/{booking:code}', [BookingCheckController::class, 'show'])->name('bookings.check.show');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', fn (Request $request): RedirectResponse => $request->user()->isAdmin()
        ? redirect('/admin')
        : to_route('bookings.index'))->name('dashboard');

    Route::get('/tiket-pesawat/{flightTicket}/pesan', [FlightBookingController::class, 'create'])->name('flight-bookings.create');
    Route::post('/tiket-pesawat/{flightTicket}/pesan', [FlightBookingController::class, 'store'])->name('flight-bookings.store');
    Route::get('/paket-umroh/{umrohPackage}/pesan', [UmrohBookingController::class, 'create'])->name('umroh-bookings.create');
    Route::post('/paket-umroh/{umrohPackage}/pesan', [UmrohBookingController::class, 'store'])->name('umroh-bookings.store');

    Route::get('/booking-saya', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/booking-saya/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::post('/booking-saya/{booking:code}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/booking-saya/{booking:code}/bukti-transfer', [PaymentProofController::class, 'store'])
        ->middleware('throttle:payment-proofs')
        ->name('payment-proofs.store');
});
