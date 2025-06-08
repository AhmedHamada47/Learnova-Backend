<?php
    // Note: This middleware should be tenancy-aware
    // Consider checking tenant context for locale preferences

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * List of allowed locales
     */
    protected array $allowedLocales = ['en', 'ar'];

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check session first
        if (Session::has('locale')) {
            $locale = Session::get('locale');
            if ($this->isValidLocale($locale)) {
                App::setLocale($locale);
            } else {
                // Clear invalid locale from session
                Session::forget('locale');
                // Set default locale
                App::setLocale(config('app.locale', 'en'));
            }
        }
        // Then check cookie from FilamentLanguageSwitch
        elseif (isset($_COOKIE['filament_language_switch_locale'])) {
            $locale = $_COOKIE['filament_language_switch_locale'];
            if ($this->isValidLocale($locale)) {
                App::setLocale($locale);
                Session::put('locale', $locale);
            } else {
                // Clear invalid cookie
                setcookie('filament_language_switch_locale', '', time() - 3600);
                // Set default locale
                App::setLocale(config('app.locale', 'en'));
            }
        }
        // Finally fall back to Accept-Language header
        elseif ($request->hasHeader('Accept-Language')) {
            $locale = $request->header('Accept-Language');
            if ($this->isValidLocale($locale)) {
                App::setLocale($locale);
            } else {
                // Set default locale
                App::setLocale(config('app.locale', 'en'));
            }
        }
        
        return $next($request);
    }

    /**
     * Check if the locale is valid
     */
    protected function isValidLocale(string $locale): bool 
    {
        // Check if locale is in our allowed list
        if (in_array($locale, $this->allowedLocales)) {
            return true;
        }

        // Check if it's a valid locale in the app.locales config
        if (array_key_exists($locale, config('app.locales', []))) {
            return true;
        }

        // Check for corruption (like encoded strings or very long values)
        if (strlen($locale) > 10) {
            return false;
        }

        // Basic format validation (should be like 'en', 'en-US', etc.)
        if (!preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $locale)) {
            return false;
        }

        return false; // Default to rejecting unknown locales
    }
}
