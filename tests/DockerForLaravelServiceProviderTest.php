<?php

namespace MalickTeuwDev\DockerForLaravel\Tests;

use PMT\DockerForLaravel\DockerForLaravelServiceProvider;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\TestCase;

class DockerForLaravelServiceProviderTest extends TestCase
{
    public function test_service_provider_registers_commands()
    {
        $provider = new DockerForLaravelServiceProvider(app());

        // Test that commands are registered
        $commands = [
            'docker:init',
            'docker:start',
            'docker:stop',
            'docker:rebuild',
            'docker:shell',
            'docker:db-shell',
            'docker:artisan',
            'docker:deploy-prod',
            'docker:sync-db',
        ];

        foreach ($commands as $command) {
            $this->assertTrue(Artisan::hasCommand($command), "Command {$command} should be registered");
        }
    }
}
