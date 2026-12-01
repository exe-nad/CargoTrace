<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Public Landing Page (Slide 1 & Welcome to CargoTrace)
Route::get('/', function () {
    return view('welcome');
})->name('landing');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/home', [DashboardController::class, 'index'])->name('home');

    // Shipments
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
    Route::get('/shipments/export', [ShipmentController::class, 'export'])->name('shipments.export');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::post('/shipments/{id}/transition', [ShipmentController::class, 'transition'])->name('shipments.transition');

    // Tracking & Dedicated 3D Globe Map Room
    Route::get('/maps', [TrackingController::class, 'globe'])->name('maps.globe');
    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/tracking/{number}', [TrackingController::class, 'show'])->name('tracking.show');
    Route::get('/tracking/{number}/print', [TrackingController::class, 'printWaybill'])->name('tracking.print');
    Route::post('/tracking/{id}/event', [TrackingController::class, 'storeEvent'])->name('tracking.event.store');

    // Exceptions
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::post('/exceptions', [ExceptionController::class, 'store'])->name('exceptions.store');
    Route::post('/exceptions/{id}/status', [ExceptionController::class, 'updateStatus'])->name('exceptions.status');

    // Carriers
    Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
    Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');

    // Reports & Analytics
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // Audit Log (Admin only)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit.index');

    // Notifications
    Route::post('/notifications/mark-read/{id?}', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    // User Profile Management (Admin, Operator, Customer)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});
