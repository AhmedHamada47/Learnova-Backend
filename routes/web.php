<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

Route::get('/', function () {
    return view('welcome');
});

// Language switch route - simple naming for all domains
Route::get('language/{locale}', function ($locale) {
    // Only allow valid locales (either in config or our allowed list)
    $allowedLocales = ['en', 'ar'];

    if (array_key_exists($locale, config('app.locales')) || in_array($locale, $allowedLocales)) {
        // Validate that the locale is a simple string (no weird encoded values)
        if (strlen($locale) <= 10 && preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $locale)) {
            Session::put('locale', $locale);
            App::setLocale($locale);
            // Also set the cookie for FilamentLanguageSwitch
            cookie()->queue(cookie()->forever('filament_language_switch_locale', $locale));
        }
    }

    return redirect()->back();
})->name('locale.switch');

// Alias route for compatibility with different naming
Route::get('language-switch/{locale}', function ($locale) {
//     return redirect()->route('locale.switch', ['locale' => $locale]); // Commented out duplicate route
})->name('language.switch');

// Simple route for Filament compatibility
Route::get('filament-language-switch/{locale}', function ($locale) {
    return \BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch::trigger($locale);
})->name('filament-language-switch');
