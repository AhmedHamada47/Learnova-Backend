<?php

namespace App\Providers;

use App\Policies\ExamCategoryPolicy;
use App\Policies\OnlineExamPolicy;
use App\Services\Tenant\CDC\CdcConnectorService;
use BezhanSalleh\FilamentLanguageSwitch\LanguageSwitch;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register CDC Connector Service
        $this->app->singleton(CdcConnectorService::class, function ($app) {
            return new CdcConnectorService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')||$this->app->environment('development')) {
            URL::forceScheme('https');
        }
        Gate::Policy("ExamCategory", ExamCategoryPolicy::class);
        Gate::Policy("OnlineExam", OnlineExamPolicy::class);

        LanguageSwitch::configureUsing(function (LanguageSwitch $switch) {
            $switch
                ->locales(['ar','en']) // Define supported locales
                ->labels([ // Define custom labels for locales
                    'ar' => 'عربي',
                    'en' => 'English',
                ])
                ->visible(insidePanels: true, outsidePanels: false) // Make visible inside panels only
                ->circular(false) // Make the switch rectangular
                ->displayLocale('en') // Display locale names in English
                ->renderHook('panels::global-search.after'); // Position after global search
        });

        if ($this->app->runningInConsole() &&
            env('AUTO_REGISTER_CDC', true) &&
            !$this->app->runningUnitTests() &&
            $this->app['config']->get('database.connections.central')) {

            // Don't run during composer scripts
            if (!in_array('--no-scripts', $_SERVER['argv'] ?? [])) {
                $this->app->booted(function () {
                    // Use a try/catch to avoid failing the entire build if this fails
                    try {
                        // Only attempt if we can connect to the database
                        if ($this->app->make('db')->connection('central')->getDatabaseName()) {
                            $this->app->make(Kernel::class)
                                ->call('cdc:connectors', ['action' => 'create', '--tenant' => 'all']);
                        }
                    } catch (\Exception $e) {
                        // Log the error but don't fail the build
                        $this->app->make('log')->warning(
                            "Auto CDC connector registration skipped: " . $e->getMessage()
                        );
                    }
                });
            }
        }
    }
}
