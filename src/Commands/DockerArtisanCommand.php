<?php

namespace YourVendor\DockerForLaravel\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class DockerArtisanCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:artisan {artisan-command} {--user=www-data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run Laravel artisan commands in Docker container';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $artisanCommand = $this->argument('artisan-command');
        $user = $this->option('user');
        $containerName = $this->getContainerName('app');

        if (!$containerName) {
            $this->error('❌ PHP container not found. Make sure Docker containers are running.');
            return 1;
        }

        $this->info("⚡ Running: php artisan {$artisanCommand}");

        $process = new Process(['docker', 'exec', '-it', $containerName, 'php', 'artisan', $artisanCommand]);
        $process->setWorkingDirectory(base_path());
        $process->setTimeout(300); // 5 minutes timeout

        try {
            $process->mustRun(function ($type, $buffer) {
                $this->output->write($buffer);
            });
            return 0;
        } catch (ProcessFailedException $exception) {
            $this->error('❌ Failed to run artisan command:');
            $this->error($exception->getMessage());
            return 1;
        }
    }

    /**
     * Get container name by service.
     */
    protected function getContainerName(string $service): ?string
    {
        $envPath = base_path('.env');
        $projectName = 'laravel_app'; // default
        $containerSuffix = '';

        if (file_exists($envPath)) {
            $envContent = file_get_contents($envPath);
            if (preg_match('/PROJECT_NAME=(.+)/', $envContent, $matches)) {
                $projectName = trim($matches[1]);
            }
            if (preg_match('/CONTAINER_SUFFIX=(.+)/', $envContent, $matches)) {
                $containerSuffix = trim($matches[1]);
            }
        }

        $fullName = "{$projectName}_{$containerSuffix}_{$service}";

        // Check if container exists
        $process = new Process(['docker', 'ps', '-q', '-f', "name={$fullName}"]);
        $process->run();

        return $process->isSuccessful() && !empty(trim($process->getOutput())) ? $fullName : null;
    }
}
