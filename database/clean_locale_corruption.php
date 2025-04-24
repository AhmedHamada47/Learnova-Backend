<?php

// A simple script to clean up any corrupted locale data that might exist
// This should be run once to resolve the current corruption issue

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use Illuminate\Http\Request;

// Check for corrupted cookie data
if (isset($_COOKIE['filament_language_switch_locale'])) {
    $locale = $_COOKIE['filament_language_switch_locale'];
    
    // Validate the locale format
    if (strlen($locale) > 10 || !preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $locale)) {
        // Delete the corrupted cookie
        setcookie('filament_language_switch_locale', '', time() - 3600, '/');
        echo "Deleted corrupted filament_language_switch_locale cookie.\n";
    } else {
        echo "filament_language_switch_locale cookie is valid: " . $locale . ".\n";
    }
} else {
    echo "No filament_language_switch_locale cookie found.\n";
}

echo "Done. Make sure to clear your browser cache and cookies for this domain to ensure clean state.\n";
