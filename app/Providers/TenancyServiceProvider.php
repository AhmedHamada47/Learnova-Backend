<?php

declare(strict_types=1);

namespace App\Providers;


use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;
use Stancl\Tenancy\Resolvers\DomainTenantResolver;

class TenancyServiceProvider extends ServiceProvider
{
    // By default, no namespace is used to support the callable array syntax.
    public static string $controllerNamespace = '';

    public function events()
    {
        return [
            // Tenant events
            Events\CreatingTenant::class => [],
            Events\TenantCreated::class => [
                JobPipeline::make([
                    Jobs\CreateDatabase::class,
                    Jobs\MigrateDatabase::class,
                ])->send(function (Events\TenantCreated $event) {
                    return $event->tenant;
                })->shouldBeQueued(false),
                // Add cache invalidation for new tenant
                function (Events\TenantCreated $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->tenant);
                },
            ],
            Events\SavingTenant::class => [],
            Events\TenantSaved::class => [
                // Add cache invalidation for saved tenant
                function (Events\TenantSaved $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->tenant);
                },
            ],
            Events\UpdatingTenant::class => [],
            Events\TenantUpdated::class => [
                // Add cache invalidation for updated tenant
                function (Events\TenantUpdated $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->tenant);
                },
            ],
            Events\DeletingTenant::class => [],
            Events\TenantDeleted::class => [
                JobPipeline::make([
                    Jobs\DeleteDatabase::class,
                ])->send(function (Events\TenantDeleted $event) {
                    return $event->tenant;
                })->shouldBeQueued(false),
                // Add cache invalidation for deleted tenant
                function (Events\TenantDeleted $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->tenant);
                },
            ],

            // Domain events
            Events\CreatingDomain::class => [],
            Events\DomainCreated::class => [
                // Invalidate cache when domain is created
                function (Events\DomainCreated $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->domain->tenant);
                },
            ],
            Events\SavingDomain::class => [],
            Events\DomainSaved::class => [
                // Invalidate cache when domain is saved
                function (Events\DomainSaved $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->domain->tenant);
                },
            ],
            Events\UpdatingDomain::class => [],
            Events\DomainUpdated::class => [
                // Invalidate cache when domain is updated
                function (Events\DomainUpdated $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->domain->tenant);
                },
            ],
            Events\DeletingDomain::class => [],
            Events\DomainDeleted::class => [
                // Invalidate cache when domain is deleted
                function (Events\DomainDeleted $event) {
                    app(DomainTenantResolver::class)->invalidateCache($event->domain->tenant);
                },
            ],

            // Database events
            Events\DatabaseCreated::class => [],
            Events\DatabaseMigrated::class => [],
            Events\DatabaseSeeded::class => [],
            Events\DatabaseRolledBack::class => [],
            Events\DatabaseDeleted::class => [],

            // Tenancy events
            Events\InitializingTenancy::class => [],
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
            ],

            Events\EndingTenancy::class => [],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
                function (Events\TenancyEnded $event) {
                    $permissionRegistrar = app(\Spatie\Permission\PermissionRegistrar::class);
                    $permissionRegistrar->cacheKey = 'spatie.permission.cache';
                }
            ],

            Events\BootstrappingTenancy::class => [],
            Events\TenancyBootstrapped::class => [
                function (Events\TenancyBootstrapped $event) {
                    $permissionRegistrar = app(\Spatie\Permission\PermissionRegistrar::class);
                    $permissionRegistrar->cacheKey = 'spatie.permission.cache.tenant.' . $event->tenancy->tenant->getTenantKey();
                }
            ],
            Events\RevertingToCentralContext::class => [],
            Events\RevertedToCentralContext::class => [],

            // Resource syncing
            Events\SyncedResourceSaved::class => [
                Listeners\UpdateSyncedResource::class,
            ],

            // Fired only when a synced resource is changed in a different DB than the origin DB (to avoid infinite loops)
            Events\SyncedResourceChangedInForeignDatabase::class => [],
        ];
    }

    public function register()
    {
        //
    }

    public function boot()
    {
        $this->bootEvents();
        $this->mapRoutes();

        // Enable domain resolver caching
        DomainTenantResolver::$shouldCache = true;
        DomainTenantResolver::$cacheTTL = 3600; // 1 hour
        DomainTenantResolver::$cacheStore = 'redis';

        $this->makeTenancyMiddlewareHighestPriority();
    }

    protected function bootEvents()
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }
    }

    protected function mapRoutes()
    {
        $this->app->booted(function () {
            if (file_exists(base_path('routes/tenant.php'))) {
                Route::namespace(static::$controllerNamespace)
                    ->group(base_path('routes/tenant.php'));
            }
            
            // Map tenant API routes
            $tenantApiRoutes = glob(base_path('routes/Tenant/*-api.php'));
            foreach ($tenantApiRoutes as $routeFile) {
                Route::prefix('api')
                    ->namespace(static::$controllerNamespace)
                    ->group($routeFile);
            }
        });
    }

    protected function makeTenancyMiddlewareHighestPriority()
    {
        $tenancyMiddleware = [
            // Even higher priority than the initialization middleware
            Middleware\PreventAccessFromCentralDomains::class,

            Middleware\InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            Middleware\InitializeTenancyByDomainOrSubdomain::class,
            Middleware\InitializeTenancyByPath::class,
            Middleware\InitializeTenancyByRequestData::class,
        ];

        foreach (array_reverse($tenancyMiddleware) as $middleware) {
            $this->app[\Illuminate\Contracts\Http\Kernel::class]->prependToMiddlewarePriority($middleware);
        }
    }
}
