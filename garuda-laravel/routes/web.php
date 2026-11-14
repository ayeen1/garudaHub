<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\DashboardController;  
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProjectController::class, 'index'])->name('projects.index');

// dasbor, untuk semua yang sudah login
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

// grup khusus klien
Route::middleware(['auth', 'role:client'])->group(function () {
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::post('/projects/{project}/bids/{bid}/pick', [BidController::class, 'pick'])
        ->scopeBindings()
        ->name('bids.pick');
});

Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

// khusus developer
Route::post('/projects/{project}/bids', [BidController::class, 'store'])
    ->middleware(['auth', 'role:developer'])
    ->name('bids.store');

// khusus tamu
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
