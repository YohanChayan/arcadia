<?php

use App\Http\Controllers\AccessRequestController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\GuidePageController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LegacyPathController;
use App\Http\Controllers\PrivacyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
|
| Each page has one address, in English like the code, and a name with no language in it. The
| screens speak the UI language the visitor chose (`language`, kept in the session); a guide's
| link speaks the guide's own. The addresses that carried a language — `/es/…`, `/guia/…` —
| answer with a 301 to their page (`LegacyPathController`).
|
| Every other path is a 404. Fortify's account screens, the settings pages, the editor, the
| reader's pages and the devices page are each registered in their own file.
|
*/

Route::get('/', LandingController::class)->name('home');

// The language of the screens, from any page's switch.
Route::put('/language', LanguageController::class)->name('language');

// "Continue with Google".
Route::controller(GoogleController::class)->prefix('auth/google')->name('auth.google')->group(function () {
    Route::get('/', 'redirect');
    Route::get('/callback', 'callback')->name('.callback');
});

// Anyone asks for a guide, from the landing page's popup — no account needed; a signed-in one is
// recorded with it. A person sends one or two; more than five in ten minutes from one address is
// not a person.
Route::post('/ask', InquiryController::class)
    ->middleware('throttle:5,10')
    ->name('inquiry');

// The guides open for enrollment, each card opening its presentation (ADR 0023).
Route::get('/guides', CatalogueController::class)->name('catalogue');

// A guide, by its link, in its own language. Its readers read it; anyone else is shown what it is
// about and, while it is open, may ask to enroll (ADR 0022). The device check is the
// controller's, for a reader only (`RecogniseDevice::check()`).
Route::get('/guide/{token}', GuidePageController::class)
    ->where('token', '[a-z0-9]{24}')
    ->name('guide');

// An account the guide is not shared with asks to enroll in it. No device: asking is not reading.
Route::post('/guide/{token}/access', AccessRequestController::class)
    ->where('token', '[a-z0-9]{24}')
    ->middleware(['auth', 'verified', 'has-role', 'throttle:10,10'])
    ->name('guide.access');

// What Arcadia keeps, and what YouTube does on play.
Route::get('/privacy', PrivacyController::class)->name('privacy');

// The addresses mailed and shared before the language left the URL: one 301 each to its page,
// with the language they carried applied first.
Route::controller(LegacyPathController::class)->group(function () {
    Route::get('/guia/{token}', 'guide')->where('token', '[a-z0-9]{24}');
    Route::get('/privacidad', 'privacy');
    Route::get('/{locale}/{path?}', 'localized')->where(['locale' => 'es|en', 'path' => '.*']);
});

// The kit's account settings: the profile, the password and passkeys.
require __DIR__.'/settings.php';
