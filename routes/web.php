<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('/zoeken', function (Request $request) {
    $page = mb_strtolower(trim((string) $request->query('pagina', '')));

    return match ($page) {
        'home', 'homepage' => redirect()->route('home'),
        'openingstijden' => redirect(route('home').'#openingstijden'),
        'contact' => redirect(route('home').'#contact'),
        default => abort(404),
    };
})->name('pages.search');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
