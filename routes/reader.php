<?php

use App\Http\Controllers\Reader\AppearanceController;
use App\Http\Controllers\Reader\DashboardController;
use App\Http\Controllers\Reader\FlipCardController;
use App\Http\Controllers\Reader\HelpController;
use App\Http\Controllers\Reader\NoteController;
use App\Http\Controllers\Reader\ProgressController;
use App\Http\Controllers\Reader\QuickCheckController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| The reader's own pages
|--------------------------------------------------------------------------
|
| A signed-in reader's guides, in every language: `/my-guides`, named `reader.*`. Behind the floor and `role:reader` — the reader role of an Arcadia
| membership — and **not** `approved`: the membership is a reader's admission, and Arcadia never
| approves an account (`docs/architecture.md`).
|
| A reader's colours are saved here from the dashboard and from the guide page alike; their ticks,
| from the guide page; their notes, from the guide page too. Every one of them counts the browser as one of the reader's devices
| (`device`); the devices page itself does not, since it is where one at the limit chooses.
|
*/

Route::middleware(['disable-ssr', 'auth', 'verified', 'has-role', 'role:reader', 'device'])
    ->name('reader.')
    ->where(['reader' => '[0-9]+', 'note' => '[0-9]+'])
    ->group(function () {
        Route::prefix('my-guides')->group(function () {
            Route::get('/', DashboardController::class)->name('home');

            Route::put('/{reader}/appearance', AppearanceController::class)->name('appearance');
            Route::put('/{reader}/progress', ProgressController::class)->name('progress');
            // A video's quick check, answered: a right answer ticks it.
            Route::put('/{reader}/check', QuickCheckController::class)->middleware('throttle:60,1')->name('check');
            // A flip card of the guide's deck: known, or not yet.
            Route::put('/{reader}/cards', FlipCardController::class)->middleware('throttle:120,1')->name('cards');

            // Their own notes, on a line or a stage.
            Route::controller(NoteController::class)->prefix('{reader}/notes')->name('notes.')->group(function () {
                Route::post('/', 'store')->middleware('throttle:60,1')->name('store');
                Route::put('/{note}', 'update')->middleware('throttle:60,1')->name('update');
                Route::delete('/{note}', 'destroy')->name('destroy');
            });
        });

        // How Arcadia works, and who to write to: beside "My guides" in the reader's bar.
        Route::get('/help', HelpController::class)->name('help');
    });
