<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Phase 2 — static prototype routes
|--------------------------------------------------------------------------
| Screens are rendered from demo data (App\Support\Demo). No auth, no
| database. Phase 3 replaces these with real controllers, auth middleware
| and form handling, keeping the same route names.
*/

$todo = fn (string $title) => fn () => view('prototype.todo', ['title' => $title]);

// Public website
Route::view('/', 'public.home')->name('home');
Route::view('/features', 'public.page')->name('features');
Route::view('/how-it-works', 'public.page')->name('how');
Route::view('/pricing', 'public.page')->name('pricing');
Route::view('/about', 'public.page')->name('about');
Route::view('/contact', 'public.page')->name('contact');
Route::view('/faq', 'public.page')->name('faq');

// Phase 2 authentication screen prototypes only — no passwords, credentials or tokens are accepted.
// The real authentication endpoints and signed/tokenised reset flows will be added in Phase 3.
Route::view('/login', 'auth.prototype', ['screen' => 'login'])->name('login');
Route::view('/register', 'auth.prototype', ['screen' => 'register'])->name('register');
Route::view('/forgot-password', 'auth.prototype', ['screen' => 'forgot'])->name('password.request');
Route::view('/reset-password', 'auth.prototype', ['screen' => 'reset'])->name('password.reset');

// Workspace
// Demo product ids: seeds "1".."11", browser-created "d-…" (format check only)
Route::pattern('product', '[A-Za-z0-9_-]{1,40}');
Route::pattern('creation', '[A-Za-z0-9_-]{1,40}');

Route::prefix('app')->name('app.')->group(function () use ($todo) {
    Route::view('/', 'app.dashboard')->name('dashboard');
    Route::get('/create', [\App\Http\Controllers\Prototype\CreateWizardController::class, 'show'])->name('create');
    Route::post('/create/validate', [\App\Http\Controllers\Prototype\CreateWizardController::class, 'validateDraft'])
        ->middleware('throttle:60,1')->name('create.validate');
    Route::view('/results', 'app.results')->name('results');
    Route::controller(\App\Http\Controllers\Prototype\WorkspaceController::class)->group(function () {
        Route::get('/creations', 'creations')->name('creations');
        Route::get('/creations/{creation}', 'creation')->name('creations.show');
        Route::get('/history', 'history')->name('history');
    });
    Route::controller(\App\Http\Controllers\Prototype\ProductsController::class)->group(function () {
        Route::get('/products', 'index')->name('products');
        Route::get('/products/create', 'create')->name('products.create');
        Route::post('/products/validate', 'validateProduct')->middleware('throttle:60,1')->name('products.validate');
        Route::get('/products/{product}/edit', 'edit')->name('products.edit');
        Route::get('/products/{product}', 'show')->name('products.show');
    });
    Route::get('/business', [\App\Http\Controllers\Prototype\BusinessController::class, 'show'])->name('business');
    Route::post('/business/validate', [\App\Http\Controllers\Prototype\BusinessController::class, 'validateProfile'])
        ->middleware('throttle:60,1')->name('business.validate');
    // The profile menu entry opens Account settings (kept as a named route for Phase 3).
    Route::redirect('/profile', '/app/settings')->name('profile');
    Route::controller(\App\Http\Controllers\Prototype\SettingsController::class)->group(function () {
        Route::get('/settings', 'account')->name('settings');
        Route::post('/settings/validate', 'validateAccount')->middleware('throttle:60,1')->name('settings.validate');
        Route::get('/settings/language', 'language')->name('settings.language');
        Route::post('/settings/language', 'updateLanguage')->middleware('throttle:30,1')->name('settings.language.update');
        Route::get('/settings/security', 'security')->name('settings.security');
    });
    Route::view('/subscription', 'app.subscription')->name('subscription');
    Route::view('/help', 'app.help')->name('help');
});

// Prototype utilities
Route::view('/prototype', 'prototype.index')->name('prototype.index');
Route::view('/prototype/designs', 'prototype.designs')->name('prototype.designs');
