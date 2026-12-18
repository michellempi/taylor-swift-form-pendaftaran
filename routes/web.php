<?php

use App\Http\Controllers\ConcertRegistrationController;
use App\Http\Controllers\SupabaseAuthController;
use Illuminate\Support\Facades\Route;

// Public Landing & Registration Flow
Route::get('/', [ConcertRegistrationController::class, 'home'])->name('home');
Route::get('/register', [ConcertRegistrationController::class, 'create'])->name('registrations.create');
Route::post('/register', [ConcertRegistrationController::class, 'store'])->name('registrations.store');
Route::post('/pendaftaran', [ConcertRegistrationController::class, 'store'])->name('pendaftaran.store');
Route::get('/registration/confirmation', [ConcertRegistrationController::class, 'confirmation'])
    ->name('registrations.confirmation');

// Supabase Authentication Routes (Email & Password)
Route::get('/login', [SupabaseAuthController::class, 'showLogin'])->name('auth.login');
Route::post('/login', [SupabaseAuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('auth.login.submit');
Route::get('/signup', [SupabaseAuthController::class, 'showRegister'])->name('auth.register');
Route::post('/signup', [SupabaseAuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('auth.register.submit');
Route::post('/logout', [SupabaseAuthController::class, 'logout'])->name('auth.logout');

// Web CRUD + Realtime Dashboard Routes
Route::get('/registrations', [ConcertRegistrationController::class, 'index'])->name('registrations.index');
Route::get('/registrations/{id}', [ConcertRegistrationController::class, 'show'])
    ->whereNumber('id')
    ->name('registrations.show');

Route::middleware('supabase.auth')->group(function (): void {
    Route::get('/registrations/{id}/edit', [ConcertRegistrationController::class, 'edit'])
        ->whereNumber('id')
        ->name('registrations.edit');
    Route::put('/registrations/{id}', [ConcertRegistrationController::class, 'update'])
        ->whereNumber('id')
        ->name('registrations.update');
    Route::delete('/registrations/{id}', [ConcertRegistrationController::class, 'destroy'])
        ->whereNumber('id')
        ->name('registrations.destroy');
});

// JSON REST API CRUD Routes (matching Week 11 Routing slides)
Route::prefix('api/registrations')->name('api.registrations.')->group(function (): void {
    Route::get('/', [ConcertRegistrationController::class, 'apiIndex'])->name('index');
    Route::post('/', [ConcertRegistrationController::class, 'apiStore'])->name('store');
    Route::get('/{id}', [ConcertRegistrationController::class, 'apiShow'])
        ->whereNumber('id')
        ->name('show');
    Route::put('/{id}', [ConcertRegistrationController::class, 'apiUpdate'])
        ->whereNumber('id')
        ->middleware('supabase.auth')
        ->name('update');
    Route::delete('/{id}', [ConcertRegistrationController::class, 'apiDestroy'])
        ->whereNumber('id')
        ->middleware('supabase.auth')
        ->name('destroy');
});
