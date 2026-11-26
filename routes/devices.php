<?php

use App\Http\Controllers\Reader\DeviceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Devices
|--------------------------------------------------------------------------
|
| One browser too many: the account's devices, and its once-a-month swap. Any signed-in account
| with a role, reader or not, and without `device` — this is where one at the limit chooses.
|
*/

Route::middleware(['disable-ssr', 'auth', 'verified', 'has-role'])
    ->name('devices')
    ->group(function () {
        Route::get('/devices', [DeviceController::class, 'show']);
        Route::put('/devices/{device}', [DeviceController::class, 'replace'])
            ->whereNumber('device')->middleware('throttle:10,10')->name('.replace');
    });
