<?php

namespace App\Filament\Components;

use Filament\Components\Component;
use Filament\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;

class LanguageSwitcher extends Component
{
    protected string $view = 'filament-components.language-switcher';

    public function boot(Panel $panel): void
    {
        //
    }

    public function render(): View
    {
        return view($this->view, [
            'currentLocale' => App::getLocale(),
            'locales' => config('app.locales'),
        ]);
    }

    public static function make(): static
    {
        return app(static::class);
    }
}
