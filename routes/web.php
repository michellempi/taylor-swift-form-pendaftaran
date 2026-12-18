<?php

use App\Http\Controllers\AdminRegistrationController;
use App\Http\Controllers\ConcertRegistrationController;
use App\Http\Controllers\SupabaseAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| User / Public Fan Ticketing Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [ConcertRegistrationController::class, 'home'])->name('home');
Route::get('/register', [ConcertRegistrationController::class, 'create'])->name('registrations.create');
Route::post('/register', [ConcertRegistrationController::class, 'store'])->name('registrations.store');
Route::post('/pendaftaran', [ConcertRegistrationController::class, 'store'])->name('pendaftaran.store');
Route::get('/registration/confirmation', [ConcertRegistrationController::class, 'confirmation'])
    ->name('registrations.confirmation');

/*
|--------------------------------------------------------------------------
| Admin Authentication Routes (Supabase Auth)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->group(function (): void {
    Route::get('/login', [SupabaseAuthController::class, 'showLogin'])->name('auth.login');
    Route::post('/login', [SupabaseAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('auth.login.submit');
    Route::get('/signup', [SupabaseAuthController::class, 'showRegister'])->name('auth.register');
    Route::post('/signup', [SupabaseAuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('auth.register.submit');
    Route::post('/logout', [SupabaseAuthController::class, 'logout'])->name('auth.logout');
});

// Convenience redirects from legacy paths to the dedicated Admin Portal
Route::redirect('/login', '/admin/login');
Route::redirect('/signup', '/admin/signup');
Route::redirect('/registrations', '/admin/registrations');

/*
|--------------------------------------------------------------------------
| Admin Portal CRUD & Realtime Dashboard Routes (Protected by Supabase Auth)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware('supabase.auth')->group(function (): void {
    Route::redirect('/', '/admin/registrations')->name('dashboard');

    Route::get('/registrations', [AdminRegistrationController::class, 'index'])->name('registrations.index');
    Route::get('/registrations/create', [AdminRegistrationController::class, 'create'])->name('registrations.create');
    Route::post('/registrations', [AdminRegistrationController::class, 'store'])->name('registrations.store');
    Route::get('/registrations/{id}', [AdminRegistrationController::class, 'show'])
        ->whereNumber('id')
        ->name('registrations.show');
    Route::get('/registrations/{id}/edit', [AdminRegistrationController::class, 'edit'])
        ->whereNumber('id')
        ->name('registrations.edit');
    Route::put('/registrations/{id}', [AdminRegistrationController::class, 'update'])
        ->whereNumber('id')
        ->name('registrations.update');
    Route::delete('/registrations/{id}', [AdminRegistrationController::class, 'destroy'])
        ->whereNumber('id')
        ->name('registrations.destroy');
});

/*
|--------------------------------------------------------------------------
| JSON REST API CRUD Routes (Protected by Supabase Auth)
|--------------------------------------------------------------------------
*/
Route::prefix('api/registrations')->name('api.registrations.')->middleware('supabase.auth')->group(function (): void {
    Route::get('/', [AdminRegistrationController::class, 'apiIndex'])->name('index');
    Route::post('/', [AdminRegistrationController::class, 'apiStore'])->name('store');
    Route::get('/{id}', [AdminRegistrationController::class, 'apiShow'])
        ->whereNumber('id')
        ->name('show');
    Route::put('/{id}', [AdminRegistrationController::class, 'apiUpdate'])
        ->whereNumber('id')
        ->name('update');
    Route::delete('/{id}', [AdminRegistrationController::class, 'apiDestroy'])
        ->whereNumber('id')
        ->name('destroy');
});
