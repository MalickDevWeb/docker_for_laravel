<?php

namespace MalickTeuwDev\DockerForLaravel;

use Illuminate\Support\ServiceProvider;
use MalickTeuwDev\DockerForLaravel\Commands\DockerInitCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerStartCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerStopCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerRebuildCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerShellCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerDbShellCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerArtisanCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerDeployProdCommand;
use MalickTeuwDev\DockerForLaravel\Commands\DockerSyncDbCommand;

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
