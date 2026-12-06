<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BankAccountController;
use App\Http\Controllers\Api\V1\BookingCheckController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\DestinationController;
use App\Http\Controllers\Api\V1\FlightTicketController;
use App\Http\Controllers\Api\V1\PhotoCreditController;
use App\Http\Controllers\Api\V1\UmrohPackageController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware('throttle:api')->group(function () {
    Route::middleware('throttle:mobile-auth')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
    });

    Route::get('/flight-tickets', [FlightTicketController::class, 'index'])->name('flight-tickets.index');
    Route::get('/flight-tickets/search-options', [FlightTicketController::class, 'searchOptions'])->name('flight-tickets.search-options');
    Route::get('/flight-tickets/facets', [FlightTicketController::class, 'facets'])->name('flight-tickets.facets');
    Route::get('/flight-tickets/{flightTicket:id}', [FlightTicketController::class, 'show'])->name('flight-tickets.show');
    Route::get('/umroh-packages', [UmrohPackageController::class, 'index'])->name('umroh-packages.index');
    Route::get('/umroh-packages/{umrohPackage:id}', [UmrohPackageController::class, 'show'])->name('umroh-packages.show');
    Route::get('/bank-accounts', BankAccountController::class)->name('bank-accounts.index');
    Route::get('/destinations', DestinationController::class)->name('destinations.index');
    Route::get('/company', CompanyController::class)->name('company');
    Route::get('/photo-credits', PhotoCreditController::class)->name('photo-credits.index');
    Route::post('/bookings/check', BookingCheckController::class)
        ->middleware('throttle:booking-check')
        ->name('bookings.check');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        Route::post('/auth/email/verification-notification', [AuthController::class, 'resendVerificationEmail'])
            ->middleware('throttle:verification-emails')
            ->name('auth.verification.send');

        Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking:code}', [BookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking:code}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

        Route::middleware('verified')->group(function () {
            Route::post('/flight-tickets/{flightTicket:id}/bookings', [BookingController::class, 'storeFlight'])->name('flight-tickets.bookings.store');
            Route::post('/umroh-packages/{umrohPackage:id}/bookings', [BookingController::class, 'storeUmroh'])->name('umroh-packages.bookings.store');
            Route::post('/bookings/{booking:code}/payment-proofs', [BookingController::class, 'storePaymentProof'])
                ->middleware('throttle:payment-proofs')
                ->name('bookings.payment-proofs.store');
        });

        Route::middleware('auth:sanctum')->group(function () {
        Route::put('/profile', [ProfileController::class, 'update']);
        });
    });
});
