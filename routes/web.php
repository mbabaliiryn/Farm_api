<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Web\SuperAdminController;

Route::get('/', function () {
    return redirect('/superadmin/login');
});

Route::get('/superadmin/login', [SuperAdminController::class, 'showLoginForm'])->name('login');
Route::post('/superadmin/login', [SuperAdminController::class, 'login']);

Route::middleware(['auth'])->group(function () {
    Route::post('/superadmin/logout', [SuperAdminController::class, 'logout'])->name('logout');
    Route::get('/superadmin/dashboard', [SuperAdminController::class, 'dashboard']);
    Route::get('/superadmin/business/create', [SuperAdminController::class, 'showCreateBusinessForm']);
    Route::post('/superadmin/business/create', [SuperAdminController::class, 'storeBusiness']);
});
