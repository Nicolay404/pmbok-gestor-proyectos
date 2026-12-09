<?php

namespace App\Providers;

use App\Contracts\ProjectScoped;
use App\Policies\ClosingPolicy;
use App\Policies\MonitoringPolicy;
use App\Policies\ProjectScopePolicy;
use App\Policies\ScorecardPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultView('pagination.tailwind');

        Gate::policy(ProjectScoped::class, ProjectScopePolicy::class);

        Gate::define('cmi.view-index', [ScorecardPolicy::class, 'viewIndex']);
        Gate::define('cmi.view-portfolio', [ScorecardPolicy::class, 'viewPortfolio']);
        Gate::define('cmi.view-project', [ScorecardPolicy::class, 'viewProject']);
        Gate::define('cmi.configure-kpis', [ScorecardPolicy::class, 'configureKpis']);
        Gate::define('cmi.configure-defaults', [ScorecardPolicy::class, 'configureDefaults']);
        Gate::define('cmi.export-portfolio', [ScorecardPolicy::class, 'exportPortfolio']);
        Gate::define('cmi.export-project', [ScorecardPolicy::class, 'exportProject']);
        Gate::define('cmi.record-measurements', [ScorecardPolicy::class, 'recordMeasurements']);
        Gate::define('cmi.personalize', [ScorecardPolicy::class, 'personalize']);

        Gate::define('monitoring.view', [MonitoringPolicy::class, 'view']);
        Gate::define('monitoring.manage-evm', [MonitoringPolicy::class, 'manageEvm']);
        Gate::define('monitoring.manage-changes', [MonitoringPolicy::class, 'manageChanges']);
        Gate::define('monitoring.manage-risks', [MonitoringPolicy::class, 'manageRiskFollowup']);
        Gate::define('monitoring.manage-lessons', [MonitoringPolicy::class, 'manageLessons']);
        Gate::define('closing.view', [ClosingPolicy::class, 'view']);
        Gate::define('closing.manage', [ClosingPolicy::class, 'manage']);

        Gate::guessPolicyNamesUsing(static function (string $modelClass): array {
            $classDirname = str_replace('/', '\\', dirname(str_replace('\\', '/', $modelClass)));
            $classBasename = class_basename($modelClass);
            $defaultPolicy = str_replace('\\Models', '\\Policies', $classDirname).'\\'.$classBasename.'Policy';

            if (is_subclass_of($modelClass, ProjectScoped::class)) {
                return [$defaultPolicy, ProjectScopePolicy::class];
            }

            return [$defaultPolicy];
        });
    }
}
