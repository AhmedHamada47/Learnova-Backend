<?php

namespace App\Providers;

use Filament\Support\Facades\FilamentView;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;

class FilamentTranslationServiceProvider extends ServiceProvider
{
    /**
     * List of allowed locales
     */
    protected array $allowedLocales = ['en', 'ar'];
    
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Set the application locale for Filament
        $this->configureLocale();
        
        // Add the RTL support for Arabic
        FilamentView::registerRenderHook(
            'panels::head.end',
            fn (): string => $this->getRtlStyles(),
        );
        
        // Register the language switcher
        $this->registerLanguageSwitcher();
    }
    
    /**
     * Configure the locale of the application.
     */
    protected function configureLocale(): void
    {
        // Check for locale in session first
        if (Session::has('locale')) {
            $locale = Session::get('locale');
            if ($this->isValidLocale($locale)) {
                App::setLocale($locale);
            } else {
                // Clear invalid locale
                Session::forget('locale');
                // Set default locale
                App::setLocale(config('app.locale', 'en'));
            }
        }
        // Then check for FilamentLanguageSwitch cookie
        elseif (Cookie::has('filament_language_switch_locale')) {
            $locale = Cookie::get('filament_language_switch_locale');
            if ($this->isValidLocale($locale)) {
                App::setLocale($locale);
                Session::put('locale', $locale);
            } else {
                // Clear invalid cookie
                Cookie::forget('filament_language_switch_locale');
                // Set default locale
                App::setLocale(config('app.locale', 'en'));
            }
        }
        // Finally fall back to app default
        else {
            App::setLocale(config('app.locale', 'en'));
        }
    }
    
    /**
     * Register the custom language switcher alongside FilamentLanguageSwitch
     */
    protected function registerLanguageSwitcher(): void
    {
        // This is our fallback if the FilamentLanguageSwitch doesn't render
        FilamentView::registerRenderHook(
            'panels::user-menu.after',
            fn (): string => view('filament-components.language-switcher', [
                'currentLocale' => App::getLocale(),
                'locales' => config('app.locales'),
            ])->render()
        );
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
    
    /**
     * Get the RTL styles for Arabic language.
     */
    protected function getRtlStyles(): string
    {
        if (App::getLocale() === 'ar') {
            return <<<'HTML'
            <style>
                /* RTL styling for Arabic */
                html[dir="ltr"] {
                    direction: rtl !important;
                }
                
                .fi-sidebar {
                    margin-right: 0 !important;
                    margin-left: auto !important;
                }
                
                .fi-sidebar-item-label, .fi-sidebar-group-label {
                    text-align: right !important;
                }
                
                .fi-sidebar-item-icon {
                    margin-left: 0.5rem !important;
                    margin-right: 0 !important;
                }
                
                .fi-ta-content {
                    text-align: right !important;
                }
                
                .fi-fo-field-wrp {
                    text-align: right !important;
                }
                
                .fi-btn-label {
                    text-align: right !important;
                }
            </style>
            HTML;
        }
        
        return '';
    }
}
