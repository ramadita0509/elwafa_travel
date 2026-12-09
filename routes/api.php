<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BankAccountController;
use App\Http\Controllers\Api\V1\BookingCheckController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CatalogProductController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\DestinationController;
use App\Http\Controllers\Api\V1\FlightTicketController;
use App\Http\Controllers\Api\V1\InquiryController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PhotoCreditController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\BookingInvoiceDownloadController;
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
    Route::get('/catalog', [CatalogProductController::class, 'overview'])->name('catalog.overview');
    Route::get('/catalog-products', [CatalogProductController::class, 'index'])->name('catalog-products.index');
    Route::get('/catalog-products/{catalogProduct:slug}', [CatalogProductController::class, 'show'])->name('catalog-products.show');
    Route::get('/inquiries/options', [InquiryController::class, 'options'])->name('inquiries.options');
    Route::post('/inquiries', [InquiryController::class, 'store'])
        ->middleware('throttle:inquiries')
        ->name('inquiries.store');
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
        Route::get('/bookings/{booking:code}/invoice', [BookingInvoiceDownloadController::class, 'customer'])->name('bookings.invoice');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

        Route::middleware('verified')->group(function () {
            Route::post('/flight-tickets/{flightTicket:id}/bookings', [BookingController::class, 'storeFlight'])->name('flight-tickets.bookings.store');
            Route::post('/catalog-products/{catalogProduct:slug}/bookings', [BookingController::class, 'storeCatalog'])->name('catalog-products.bookings.store');
            Route::post('/bookings/{booking:code}/payment-proofs', [BookingController::class, 'storePaymentProof'])
                ->middleware('throttle:payment-proofs')
                ->name('bookings.payment-proofs.store');
        });

        Route::middleware('auth:sanctum')->group(function () {
            Route::put('/profile', [ProfileController::class, 'update']);
        });
    });
});
