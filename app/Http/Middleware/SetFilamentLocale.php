<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetFilamentLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        // Priority order for locale detection:
        // 1. URL parameter
        // 2. Session
        // 3. Cookie (for FilamentLanguageSwitch compatibility)
        // 4. User's browser Accept-Language header
        // 5. Default from config

        $locale = null;

        // Check URL parameter first
        if ($request->has('locale')) {
            $locale = $request->get('locale');
        }
        
        // Check session
        if (!$locale && Session::has('locale')) {
            $locale = Session::get('locale');
        }
        
        // Check cookie for FilamentLanguageSwitch compatibility
        if (!$locale && $request->hasCookie('filament_language_switch_locale')) {
            $locale = $request->cookie('filament_language_switch_locale');
        }
        
        // Check Accept-Language header for browser preference
        if (!$locale) {
            $acceptLanguage = $request->header('Accept-Language');
            if ($acceptLanguage) {
                $preferredLanguages = explode(',', $acceptLanguage);
                foreach ($preferredLanguages as $lang) {
                    $langCode = substr(trim(explode(';', $lang)[0]), 0, 2);
                    if (array_key_exists($langCode, config('app.locales'))) {
                        $locale = $langCode;
                        break;
                    }
                }
            }
        }

        // Validate locale against available locales
        if ($locale && array_key_exists($locale, config('app.locales'))) {
            App::setLocale($locale);
            Session::put('locale', $locale);
            
            // Set cookie for consistency
            cookie()->queue(cookie()->forever('filament_language_switch_locale', $locale));
        } else {
            // Fallback to default locale
            $defaultLocale = config('app.locale', 'en');
            App::setLocale($defaultLocale);
            Session::put('locale', $defaultLocale);
        }

        return $next($request);
    }
}
