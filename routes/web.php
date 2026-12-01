<?php

use App\Http\Controllers\AfspraakController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PatientController;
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

    Route::get('/registreren', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/registreren', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/afspraken', [AfspraakController::class, 'index'])
        ->middleware('can:view-appointment-overview')
        ->name('afspraken.overzicht');

    Route::middleware('can:add-appointment')->group(function () {
        Route::get('/afspraken/nieuw', [AfspraakController::class, 'create'])->name('afspraken.create');
        Route::get('/afspraken/beschikbaarheid', [AfspraakController::class, 'availability'])->name('afspraken.beschikbaarheid');
        Route::post('/afspraken', [AfspraakController::class, 'store'])->name('afspraken.store');
    });

    Route::middleware('can:edit-appointment')->group(function () {
        Route::get('/afspraken/{afspraak}/wijzigen', [AfspraakController::class, 'edit'])->name('afspraken.edit');
        Route::put('/afspraken/{afspraak}', [AfspraakController::class, 'update'])->name('afspraken.update');
    });

    Route::patch('/afspraken/{afspraak}/annuleren', [AfspraakController::class, 'cancel'])
        ->middleware('can:cancel-appointment')
        ->name('afspraken.cancel');

    Route::delete('/afspraken/{afspraak}', [AfspraakController::class, 'destroy'])
        ->middleware('can:delete-appointment')
        ->name('afspraken.destroy');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/medewerkers', [EmployeeController::class, 'index'])->name('employees.index');

    Route::get('/agenda/{employeeId?}', [AgendaController::class, 'index'])
        ->whereNumber('employeeId')
        ->name('agenda.index');

    Route::middleware('role:admin,tandarts,mondhygienist,assistent')->group(function () {
        Route::get('/facturen', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/patienten', [PatientController::class, 'index'])->name('patients.index');
    });
});
