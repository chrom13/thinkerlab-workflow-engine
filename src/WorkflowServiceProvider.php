<?php

namespace Thinkerlab\WorkflowEngine;

use Illuminate\Support\ServiceProvider;
use Thinkerlab\WorkflowEngine\Services\WorkflowEngine;
use Thinkerlab\WorkflowEngine\Services\TaskManager;

class WorkflowServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge configuration
        $this->mergeConfigFrom(
            __DIR__.'/../config/workflow.php', 'workflow'
        );

        // Register services
        $this->app->singleton(WorkflowEngine::class, function ($app) {
            return new WorkflowEngine();
        });

        $this->app->singleton(TaskManager::class, function ($app) {
            return new TaskManager();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Publish configuration
        $this->publishes([
            __DIR__.'/../config/workflow.php' => config_path('workflow.php'),
        ], 'workflow-config');

        // Publish migrations
        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'workflow-migrations');

        // Publish views
        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/workflow'),
        ], 'workflow-views');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Load routes
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // Load views
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'workflow');

        // Register console commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                // \Thinkerlab\WorkflowEngine\Console\Commands\WorkflowCommand::class,
            ]);
        }
    }
}