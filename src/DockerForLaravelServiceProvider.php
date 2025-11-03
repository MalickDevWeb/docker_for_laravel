<?php

namespace PMT\DockerForLaravel;

use Illuminate\Support\ServiceProvider;
use PMT\DockerForLaravel\Commands\DockerInitCommand;
use PMT\DockerForLaravel\Commands\DockerStartCommand;
use PMT\DockerForLaravel\Commands\DockerStopCommand;
use PMT\DockerForLaravel\Commands\DockerRebuildCommand;
use PMT\DockerForLaravel\Commands\DockerShellCommand;
use PMT\DockerForLaravel\Commands\DockerDbShellCommand;
use PMT\DockerForLaravel\Commands\DockerArtisanCommand;
use PMT\DockerForLaravel\Commands\DockerDeployProdCommand;
use PMT\DockerForLaravel\Commands\DockerSyncDbCommand;

class DockerForLaravelServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                DockerInitCommand::class,
                DockerStartCommand::class,
                DockerStopCommand::class,
                DockerRebuildCommand::class,
                DockerShellCommand::class,
                DockerDbShellCommand::class,
                DockerArtisanCommand::class,
                DockerDeployProdCommand::class,
                DockerSyncDbCommand::class,
            ]);

            $this->publishes([
                __DIR__.'/../docker' => base_path('docker'),
                __DIR__.'/../docker-compose.yml' => base_path('docker-compose.yml'),
            ], 'docker-config');
        }
    }

    /**
     * Register the application services.
     */
    public function register()
    {
        //
    }
}
