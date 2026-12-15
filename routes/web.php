<?php

use App\Http\Controllers\Approval\ApprovalRequestController;
use App\Http\Controllers\Audit\AuditLogController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Customer\CustomerController;
use App\Http\Controllers\Customer\VehicleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\PublicServiceController;
use App\Http\Controllers\Service\ServiceController;
use App\Http\Controllers\Settings\BusinessCalendarController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\SettingController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/public/services', [PublicServiceController::class, 'index'])->name('public.services');
Route::get('/public/slots', [PublicBookingController::class, 'slots'])->name('public.slots');
Route::post('/public/bookings', [PublicBookingController::class, 'store'])->name('public.bookings.store');

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');
Route::get('/password/change', [ChangePasswordController::class, 'show'])->name('password.change');
Route::post('/password/change', [ChangePasswordController::class, 'update'])->name('password.change.post');

/*
|--------------------------------------------------------------------------
| Protected Routes (require auth)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Users (Owner only)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/roles', [UserController::class, 'syncRoles'])->name('users.roles.sync');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

    // Roles
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');

    // Approval requests
    Route::get('/approval-requests', [ApprovalRequestController::class, 'index'])->name('approval-requests.index');
    Route::post('/approval-requests/{request}/decide', [ApprovalRequestController::class, 'decide'])->name('approval-requests.decide');

    // Audit logs (Owner only)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Services
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
    Route::patch('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::patch('/services/{service}/deactivate', [ServiceController::class, 'deactivate'])->name('services.deactivate');

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::patch('/customers/{customer}/deactivate', [CustomerController::class, 'deactivate'])->name('customers.deactivate');

    // Vehicles
    Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
    Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
    Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    Route::patch('/vehicles/{vehicle}/deactivate', [VehicleController::class, 'deactivate'])->name('vehicles.deactivate');
    Route::patch('/vehicles/{vehicle}/transfer', [VehicleController::class, 'transfer'])->name('vehicles.transfer');

    // Import pelanggan (SET-07)
    Route::post('/imports/customers', [ImportController::class, 'importCustomers'])->name('imports.customers');

    // Business calendar (SET-02)
    Route::get('/settings/calendar', [BusinessCalendarController::class, 'index'])->name('settings.calendar');
    Route::post('/settings/calendar', [BusinessCalendarController::class, 'update'])->name('settings.calendar.update');
});
