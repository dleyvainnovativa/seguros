<?php

use App\Http\Controllers\Api\PaymentsController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PolizasController;
use App\Http\Controllers\Api\PolizaController as APIPolizas;
use App\Http\Controllers\ClientesController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;

Route::get('/login',    [AuthController::class, 'showLogin'])->name('login');
// Route::get('/logout',    [AuthController::class, 'logout'])->name('logout');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/auth/firebase', [AuthController::class, 'firebaseLogin'])->name('auth.firebase');

// Authenticated routes (any logged-in user)

Route::middleware('firebase.auth')->group(function () {
    Route::get('/',         [PolizasController::class, 'index'])->name('home');
    Route::get('/polizas',                 [PolizasController::class, 'index'])->name('polizas.index');
    Route::get('/polizas/cargar',          [PolizasController::class, 'create'])->name('polizas.create');
    Route::get('/polizas/{policy}',        [PolizasController::class, 'show'])->name('polizas.show');
    Route::get('/polizas/{policy}/editar', [PolizasController::class, 'edit'])->name('polizas.edit');
    Route::patch('/polizas/{policy}',      [PolizasController::class, 'update'])->name('polizas.update');

    Route::get('/clientes',           [ClientesController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/{client}',  [ClientesController::class, 'show'])->name('clientes.show');

    Route::get('/reportes', [ReportsController::class, 'index'])->name('reportes.index');

    // Profile
    Route::get('/perfil',   [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])->name('profile.update');
});

Route::post('/logout', function (\Illuminate\Http\Request $request) {
    auth()->guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');


Route::get('/api',)->name('api');
Route::middleware('firebase.auth')->prefix('api')->group(function () {
    Route::middleware('firebase.auth')->group(function () {
        Route::post('/poliza/extract', [APIPolizas::class, 'extract'])->name('api.poliza.extract');
        // Payment confirmation
        Route::post('/polizas/{policy}/pagos/{payment}/confirmar', [PaymentsController::class, 'confirm'])
            ->name('payments.confirm');
        Route::post('/polizas/{policy}/pagos/{payment}/revertir',  [PaymentsController::class, 'revert'])
            ->name('payments.revert');
    });
});
