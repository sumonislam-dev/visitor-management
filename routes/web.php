<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitorController;
use Illuminate\Support\Facades\Route;


Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/register/new', [FrontendController::class, 'indexNew'])->name('home.new'); // redesigned kiosk (preview)
// Public kiosk endpoints: CSRF-protected and rate limited per IP
Route::post('/visitor', [FrontendController::class, 'store'])->middleware('throttle:20,1')->name('visitor.store');
Route::post('/get-visitor-by-phone', [FrontendController::class, 'getVisitorByPhone'])->middleware('throttle:30,1')->name('visitor.getByPhone');
Route::post('/check-card-id', [FrontendController::class, 'checkCardId'])->middleware('throttle:60,1')->name('visitor.checkCardId');
// Lets the always-open kiosk page refresh its CSRF token before the session expires
Route::get('/csrf-token', fn () => response()->json(['token' => csrf_token()]))->middleware('throttle:30,1')->name('csrf.token');

Route::get('/dashboard', [DashboardController::class, "index"])->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {


    // Admin only: departments and employees management
    Route::middleware('role:admin')->group(function () {

    //Departments Route
    Route::get('departments', [App\Http\Controllers\DepartmentController::class, 'index'])->name('departments.index');
    Route::post('departments', [App\Http\Controllers\DepartmentController::class, 'store'])->name('departments.store');
    Route::get('departments/{id}', [App\Http\Controllers\DepartmentController::class, 'edit'])->name('departments.edit');
    Route::PUT('departments/{id}', [App\Http\Controllers\DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('departments/{id}', [App\Http\Controllers\DepartmentController::class, 'destroy'])->name('departments.destroy');

    //Employees Route

    Route::get('employees', [App\Http\Controllers\EmployeeController::class, 'index'])->name('employees.index');
    Route::get('employees/create', [App\Http\Controllers\EmployeeController::class, 'create'])->name('employees.create');
    Route::post('employees', [App\Http\Controllers\EmployeeController::class, 'store'])->name('employees.store');
    Route::get('employees/{id}', [App\Http\Controllers\EmployeeController::class, 'show'])->name('employees.show');
    Route::get('employees/{id}/edit', [App\Http\Controllers\EmployeeController::class, 'edit'])->name('employees.edit');
    Route::PUT('employees/{id}', [App\Http\Controllers\EmployeeController::class, 'update'])->name('employees.update');
    Route::post('employees/status/{id}', [App\Http\Controllers\EmployeeController::class, 'updateStatus'])->name('employees.status');

    // Users (disabled instead of deleted) and the audit trail
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
    Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity.index');
    });

    Route::get('visitors/data', [VisitorController::class, 'getData'])->name('visitors.data');
    Route::get('visitors/{visitor}/photo', [VisitorController::class, 'photo'])->name('visitors.photo');
    Route::resource('visitors', VisitorController::class)->only(['index', 'create', 'store', 'show']);

    Route::get('pending-visitors', [VisitorController::class, "pending"])->name("visitors.pending");

    Route::post('visitors/checkout/{id}', [App\Http\Controllers\VisitorController::class, 'checkout'])->name('visitors.checkout');
    Route::post('visitors/guest-checkout/{id}', [App\Http\Controllers\VisitorController::class, 'checkoutGuest'])->name('visitors.guest.checkout');
    Route::get('visitors/guests/{id}', [App\Http\Controllers\VisitorController::class, 'guestList'])->name('visitors.guest.list');
});

require __DIR__ . '/auth.php';
