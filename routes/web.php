<?php

use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminDriverController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DriverProfileFileController;
use App\Http\Controllers\DriverBookingController;
use App\Http\Controllers\DriverLocationController;
use App\Http\Controllers\DriverResubmissionController;
use App\Http\Controllers\DriverStatusController;
use App\Http\Controllers\DriverTripController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PassengerBookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TripDetailController;
use App\Http\Controllers\TripSearchController;
use App\Models\Booking;
use App\Models\Trip;
use App\Services\BookingService;
use App\Services\TripSearchService;
use Illuminate\Support\Facades\Route;

Route::get('/', [TripSearchController::class, 'home'])->name('home');
Route::get('/cari', [TripSearchController::class, 'index'])->name('trips.search');
Route::get('/trip/{trip}', [TripDetailController::class, 'show'])->name('trips.show');
Route::middleware(['auth', 'role:passenger'])->group(function () {
    Route::get('/trip/{trip}/pesan', [BookingController::class, 'create'])->name('trips.bookings.create');
    Route::post('/trip/{trip}/pesan', [BookingController::class, 'store'])->name('trips.bookings.store');
    Route::get('/pesanan', [PassengerBookingController::class, 'index'])->name('bookings.index');
    Route::get('/pesanan/{booking}/status', [PassengerBookingController::class, 'status'])
        ->middleware('throttle:120,1')
        ->name('bookings.status');
    Route::patch('/pesanan/{booking}/batal', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/pesanan/{booking}/ulasan', [ReviewController::class, 'create'])->name('bookings.reviews.create');
    Route::post('/pesanan/{booking}/ulasan', [ReviewController::class, 'store'])->name('bookings.reviews.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/notifikasi/ringkas', [NotificationController::class, 'summary'])
        ->middleware('throttle:30,1')
        ->name('notifications.summary');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/tandai-semua-dibaca', [NotificationController::class, 'markAllRead'])
        ->name('notifications.mark-all-read');
    Route::patch('/notifikasi/{id}/dibaca', [NotificationController::class, 'markRead'])
        ->name('notifications.mark-read');
    Route::get('/notifikasi/{id}/buka', [NotificationController::class, 'open'])
        ->name('notifications.open');

    Route::get('/driver/status', [DriverStatusController::class, 'show'])
        ->middleware('role:driver')
        ->name('driver.status');

    Route::get('/dashboard', fn (TripSearchService $searches) => view('dashboard', [
        'cityOptions' => $searches->cityOptions(),
        'filters' => ['seats' => 1, 'urut' => 'terdekat'],
        'activeBookings' => app(BookingService::class)->passengerDashboardBookings(request()->user()),
    ]))
        ->middleware('role:passenger')
        ->name('dashboard');

    Route::get('/files/sim/{driverProfile}', [DriverProfileFileController::class, 'showSim'])
        ->name('files.sim');

    Route::get('/files/ktp/{driverProfile}', [DriverProfileFileController::class, 'showKtp'])
        ->name('files.ktp');
});

Route::middleware(['auth', 'role:driver'])->group(function () {
    Route::get('/driver/status/edit', [DriverResubmissionController::class, 'edit'])
        ->name('driver.resubmission.edit');

    Route::patch('/driver/status', [DriverResubmissionController::class, 'update'])
        ->name('driver.resubmission.update');
});

Route::prefix('driver')->name('driver.')->middleware(['auth', 'role:driver', 'driver.approved'])->group(function () {
    Route::get('/', [DriverTripController::class, 'index'])->name('dashboard');
    Route::get('/location', [DriverLocationController::class, 'show'])->name('location');
    Route::post('/location', [DriverLocationController::class, 'update'])->name('location.update');
    Route::patch('/auto-accept', [DriverTripController::class, 'updateAutoAccept'])->name('auto-accept');
    Route::patch('/bookings/{booking}/terima', [DriverBookingController::class, 'accept'])->name('bookings.accept');
    Route::patch('/bookings/{booking}/tolak', [DriverBookingController::class, 'reject'])->name('bookings.reject');
    Route::patch('/pesanan/{booking}/dijemput', [DriverBookingController::class, 'pickedUp'])->name('bookings.picked-up');
    Route::patch('/pesanan/{booking}/diantar', [DriverBookingController::class, 'droppedOff'])->name('bookings.dropped-off');
    Route::get('/trips/create', [DriverTripController::class, 'create'])->name('trips.create');
    Route::post('/trips', [DriverTripController::class, 'store'])->name('trips.store');
    Route::get('/trips/{trip}/edit', [DriverTripController::class, 'edit'])->name('trips.edit');
    Route::put('/trips/{trip}', [DriverTripController::class, 'update'])->name('trips.update');
    Route::patch('/trips/{trip}/cancel', [DriverTripController::class, 'cancel'])->name('trips.cancel');
    Route::patch('/trips/{trip}/start', [DriverTripController::class, 'start'])->name('trips.start');
    Route::patch('/trips/{trip}/complete', [DriverTripController::class, 'complete'])->name('trips.complete');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/drivers', [AdminDriverController::class, 'index'])->name('drivers.index');
    Route::get('/drivers/{driverProfile}', [AdminDriverController::class, 'show'])->name('drivers.show');
    Route::patch('/drivers/{driverProfile}/approve', [AdminDriverController::class, 'approve'])->name('drivers.approve');
    Route::patch('/drivers/{driverProfile}/reject', [AdminDriverController::class, 'reject'])->name('drivers.reject');
    Route::patch('/reviews/{review}/hide', [AdminReviewController::class, 'hide'])->name('reviews.hide');
    Route::patch('/reviews/{review}/show', [AdminReviewController::class, 'show'])->name('reviews.show');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::patch('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
