<?php

use App\Http\Controllers\Auth\ConfirmEmailVerificationController;
use App\Http\Controllers\BookingCheckController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BookingInvoiceDownloadController;
use App\Http\Controllers\FlightBookingController;
use App\Http\Controllers\FlightTicketController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\UmrohBookingController;
use App\Http\Controllers\UmrohPackageController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::inertia('/profil-perusahaan', 'CompanyProfile')->name('company-profile');

Route::get('/tiket-pesawat', [FlightTicketController::class, 'index'])->name('flight-tickets.index');
Route::get('/tiket-pesawat/{flightTicket:slug}', [FlightTicketController::class, 'show'])->name('flight-tickets.show');
Route::get('/paket-umroh', [UmrohPackageController::class, 'index'])->name('umroh-packages.index');
Route::get('/paket-umroh/{umrohPackage:slug}', [UmrohPackageController::class, 'show'])->name('umroh-packages.show');
Route::post('/cek-booking', [BookingCheckController::class, 'store'])->middleware('throttle:booking-check')->name('bookings.check');
Route::get('/cek-booking/{booking:code}', [BookingCheckController::class, 'show'])->name('bookings.check.show');
Route::get('/email/konfirmasi/{customer}/{hash}', ConfirmEmailVerificationController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.confirm');
Route::get('/admin/invoices/{invoice:invoice_number}/preview', [InvoiceController::class, 'show'])
    ->middleware('auth:admin')
    ->name('admin.invoices.show');
Route::get('/admin/invoices/{invoice:invoice_number}/download', [BookingInvoiceDownloadController::class, 'admin'])
    ->middleware('auth:admin')
    ->name('admin.invoices.download');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', fn (): RedirectResponse => to_route('bookings.index'))->name('dashboard');

    Route::get('/tiket-pesawat/{flightTicket:slug}/pesan', [FlightBookingController::class, 'create'])->name('flight-bookings.create');
    Route::post('/tiket-pesawat/{flightTicket:slug}/pesan', [FlightBookingController::class, 'store'])->name('flight-bookings.store');
    Route::get('/paket-umroh/{umrohPackage:slug}/pesan', [UmrohBookingController::class, 'create'])->name('umroh-bookings.create');
    Route::post('/paket-umroh/{umrohPackage:slug}/pesan', [UmrohBookingController::class, 'store'])->name('umroh-bookings.store');

    Route::get('/booking-saya', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{notification}/dibaca', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifikasi/dibaca-semua', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('/booking-saya/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/booking-saya/{booking:code}/invoice', [BookingController::class, 'invoice'])->name('bookings.invoice');
    Route::get('/booking-saya/{booking:code}/invoice/download', [BookingInvoiceDownloadController::class, 'customer'])
        ->name('bookings.invoice.download');
    Route::post('/booking-saya/{booking:code}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/booking-saya/{booking:code}/bukti-transfer', [PaymentProofController::class, 'store'])
        ->middleware('throttle:payment-proofs')
        ->name('payment-proofs.store');
});
