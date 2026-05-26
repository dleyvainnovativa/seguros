<?php

use App\Console\Commands\SettleDomiciliadoPayments;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
|
| Add this block into your existing routes/console.php. Don't replace
| the file; just append.
|
*/

// Run every morning at 7am to auto-settle domiciliado payments whose
// due date is today or earlier. Skip if the previous run is still going.
Schedule::command(SettleDomiciliadoPayments::class)
    ->dailyAt('07:00')
    ->withoutOverlapping()
    ->onOneServer();
