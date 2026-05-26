<?php

use App\Http\Controllers\Api\PaymentsController;
use App\Http\Controllers\Api\PolizaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\PaymentController;

// Route::get('/',)->name('api');
// Route::middleware('firebase.auth')->group(function () {
//     Route::post('/poliza/extract', [PolizaController::class, 'extract'])->name('api.poliza.extract');
//     // Payment confirmation
//     Route::post('/polizas/{policy}/pagos/{payment}/confirmar', [PaymentsController::class, 'confirm'])
//         ->name('payments.confirm');
//     Route::post('/polizas/{policy}/pagos/{payment}/revertir',  [PaymentsController::class, 'revert'])
//         ->name('payments.revert');
// });
