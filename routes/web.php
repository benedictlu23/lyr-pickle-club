<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

// Public Customer-Facing Routes
Route::view('/', 'welcome')->name('welcome');
Volt::route('/find-booking', 'booking.find-booking')->name('find-booking');
Volt::route('/booking/receipt/{referenceCode}', 'booking.receipt')->name('booking.receipt');

// Authenticated Admin & Court Manager Routes
Route::middleware(['auth'])->group(function () {
    Volt::route('/dashboard', 'admin.dashboard')->name('dashboard');
    Volt::route('/admin/courts', 'admin.courts.index')->name('admin.courts');
    Volt::route('/admin/operating-hours', 'admin.operating-hours.index')->name('admin.operating-hours');
    Volt::route('/admin/pricing-rules', 'admin.pricing-rules.index')->name('admin.pricing-rules');
    Volt::route('/admin/bookings', 'admin.bookings.index')->name('admin.bookings');

    Volt::route('/users', 'users.index')->name('users.index');
    Volt::route('/user/profile', 'user.profile')->name('user.profile');
});
