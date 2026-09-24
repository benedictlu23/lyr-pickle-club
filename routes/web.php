<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Public Customer-Facing Routes
Route::view('/', 'welcome')->name('welcome');
Volt::route('/find-booking', 'booking.find-booking')->name('find-booking');
Volt::route('/booking/receipt/{referenceCode}', 'booking.receipt')->name('booking.receipt');

// Proof of Payment API
Route::get('/api/bookings/{referenceCode}/proof-of-payment', function (string $referenceCode) {
    $booking = \App\Models\Booking::where('reference_code', $referenceCode)->firstOrFail();
    if (!$booking->proof_of_payment_path) {
        abort(404, 'No proof of payment uploaded for this booking.');
    }

    $path = storage_path('app/public/' . $booking->proof_of_payment_path);
    if (!file_exists($path)) {
        abort(404, 'Image file not found.');
    }

    return response()->file($path);
});

// Social & Phone Authentication Routes
Route::get('/auth/{provider}/redirect', [\App\Http\Controllers\Auth\SocialAuthController::class, 'redirect'])->name('auth.social.redirect');
Route::get('/auth/{provider}/callback', [\App\Http\Controllers\Auth\SocialAuthController::class, 'callback'])->name('auth.social.callback');
Volt::route('/auth/phone', 'auth.phone-login')->name('auth.phone');
Volt::route('/auth/phone/reset', 'auth.phone-password-reset')->name('auth.phone.reset');
Route::post('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');
// Authenticated Customer & Admin Routes
Route::middleware(['auth'])->group(function () {
    // Customer Portal
    Volt::route('/customer/dashboard', 'customer.dashboard')->name('customer.dashboard');
    Volt::route('/customer/profile', 'customer.profile')->name('customer.profile');

    Route::redirect('/pickle/dashboard', 'https://hhrl.lyr.com.ph')->name('admin.dashboard');

    // Admin & Court Manager Routes
    Volt::route('/dashboard', 'admin.dashboard')->name('dashboard');
    Volt::route('/admin/courts', 'admin.courts.index')->name('admin.courts');
    Volt::route('/admin/operating-hours', 'admin.operating-hours.index')->name('admin.operating-hours');
    Volt::route('/admin/pricing-rules', 'admin.pricing-rules.index')->name('admin.pricing-rules');
    Volt::route('/admin/bookings', 'admin.bookings.index')->name('admin.bookings');
    Volt::route('/admin/carousel', 'admin.carousel.index')->name('admin.carousel');
Route::get('/carousel/image/{slide}', function (int $slide) {
    $slide = \App\Models\CarouselSlide::findOrFail($slide);
    // If the image_path is already an external URL, redirect directly
    if (str_starts_with($slide->image_path, 'http://') || str_starts_with($slide->image_path, 'https://')) {
        return redirect($slide->image_path);
    }
    // If the image_path points to a public asset, redirect to that asset
    if (str_starts_with($slide->image_path, 'assets/') || str_starts_with($slide->image_path, '/assets/')) {
        return redirect('/' . ltrim($slide->image_path, '/'));
    }
    // Otherwise treat it as a storage path
    $path = storage_path('app/public/' . $slide->image_path);
    if (!file_exists($path)) {
        abort(404, 'Image not found');
    }
    return response()->file($path);
})->name('carousel.image');
    Volt::route('/users', 'users.index')->name('users.index');
    Volt::route('/user/profile', 'user.profile')->name('user.profile');
});
