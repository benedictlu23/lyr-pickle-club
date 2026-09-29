<?php

declare(strict_types=1);

use App\Models\Court;
use App\Models\CarouselSlide;
use App\Http\Middleware\ApiTokenAuth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\Admin\UserController;
use App\Http\Controllers\API\Admin\CourtController;
use App\Http\Controllers\API\Admin\CarouselController;
use App\Http\Controllers\API\Admin\DashboardController;
use App\Http\Controllers\API\CustomerBookingController;
use App\Http\Controllers\API\Admin\PricingRuleController;
use App\Http\Controllers\API\Admin\AdminBookingController;
use App\Http\Controllers\API\Admin\SlotOverrideController;
use App\Http\Controllers\API\Admin\OperatingHourController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Ready-to-serve REST API endpoints for Android and mobile clients.
*/

// Public Authentication Endpoints
Route::prefix('auth')->group(function () {
    Route::post('phone/otp/request', [AuthController::class, 'requestOtp'])->name('api.auth.phone.otp.request');
    Route::post('phone/otp/verify', [AuthController::class, 'verifyOtp'])->name('api.auth.phone.otp.verify');
    Route::post('login', [AuthController::class, 'login'])->name('api.auth.login');

    Route::middleware([ApiTokenAuth::class])->group(function () {
        Route::get('me', [AuthController::class, 'me'])->name('api.auth.me');
        Route::post('logout', [AuthController::class, 'logout'])->name('api.auth.logout');
    });
});

// Public Discovery (for Mobile App Home & Booking flow)
Route::get('courts', function () {
    return response()->json([
        'success' => true,
        'data'    => App\Http\Controllers\API\Resources\CourtResource::collection(
            Court::active()->ordered()->get(),
        ),
    ]);
})->name('api.courts.public');

Route::get('carousel', function () {
    return response()->json([
        'success' => true,
        'data'    => App\Http\Controllers\API\Resources\CarouselSlideResource::collection(
            CarouselSlide::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(),
        ),
    ]);
})->name('api.carousel.public');

// Public Schedule Matrix (booking grid)
Route::get('availability', [CustomerBookingController::class, 'availability'])
    ->name('api.availability.public');

// Customer Booking Endpoints
Route::prefix('bookings')->group(function () {
    Route::get('/', [CustomerBookingController::class, 'index'])->name('api.bookings.index');
    Route::post('/', [CustomerBookingController::class, 'store'])->name('api.bookings.store');
    Route::get('{referenceCode}/receipt', [CustomerBookingController::class, 'receipt'])->name('api.bookings.receipt');
    Route::get('{referenceCode}/proof-of-payment', [CustomerBookingController::class, 'proofOfPayment'])->name('api.bookings.proof');
    Route::post('{referenceCode}/proof-of-payment', [CustomerBookingController::class, 'uploadProofOfPayment'])->name('api.bookings.proof.upload');
    Route::post('{referenceCode}/cancel', [CustomerBookingController::class, 'cancel'])->name('api.bookings.cancel');
});

// Authenticated Customer Endpoints
Route::middleware([ApiTokenAuth::class])->prefix('customer')->group(function () {
    Route::get('bookings', [CustomerBookingController::class, 'history'])->name('api.customer.bookings.history');
});

// Authenticated Admin Endpoints
Route::middleware([ApiTokenAuth::class.':admin'])->prefix('admin')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'stats'])->name('api.admin.dashboard');
    Route::get('reports/revenue', [DashboardController::class, 'revenue'])->name('api.admin.reports.revenue');

    Route::apiResource('bookings', AdminBookingController::class)->parameters(['bookings' => 'referenceCode']);
    Route::post('bookings/{referenceCode}/status', [AdminBookingController::class, 'updateStatus'])->name('api.admin.bookings.status');
    Route::apiResource('courts', CourtController::class);
    Route::apiResource('operating-hours', OperatingHourController::class);
    Route::apiResource('pricing-rules', PricingRuleController::class);
    Route::apiResource('carousel', CarouselController::class);
    Route::apiResource('users', UserController::class);
    Route::apiResource('slot-overrides', SlotOverrideController::class);
});
