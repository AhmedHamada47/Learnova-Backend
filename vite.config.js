import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/filament-rtl.css',
                'resources/css/filament-dashboard.css',
                'resources/js/app.js',
                'resources/css/filament/central/theme.css',
                'resources/css/filament/tenant/theme.css',
            ],
            refresh: true,
        }),
    ],
    build: {
        // Use relative paths for assets
        assetsDir: 'assets',
    },
    // Make sure assets are served from the correct base path
    base: '/',
});
