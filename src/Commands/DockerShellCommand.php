<?php

namespace YourVendor\DockerForLaravel\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class DockerShellCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:shell {user=www-data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Access PHP container shell';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $user = $this->argument('user');
        $containerName = $this->getContainerName('app');

        if (!$containerName) {
            $this->error('❌ PHP container not found. Make sure Docker containers are running.');
            return 1;
        }

        $this->info("🐚 Accessing PHP container shell as {$user}...");

        $process = new Process(['docker', 'exec', '-it', $containerName, 'bash', '-l']);
        $process->setWorkingDirectory(base_path());
        $process->setTimeout(null); // No timeout for interactive shell

        try {
            $process->mustRun(function ($type, $buffer) {
                $this->output->write($buffer);
            });
            return 0;
        } catch (ProcessFailedException $exception) {
            $this->error('❌ Failed to access container shell:');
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
