<?php

namespace YourVendor\DockerForLaravel\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class DockerSyncDbCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:sync-db';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize databases between local and remote environments';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $scriptPath = $this->getScriptPath('sync_db.sh');

        if (!file_exists($scriptPath)) {
            $this->error("Script not found: {$scriptPath}");
            $this->warn('Make sure to publish the Docker assets first:');
            $this->warn('php artisan vendor:publish --provider="YourVendor\DockerForLaravel\DockerForLaravelServiceProvider" --tag=docker-config');
            return 1;
        }

        $this->info('🔄 Starting database synchronization...');

        $process = new Process(['bash', $scriptPath]);
        $process->setWorkingDirectory(base_path());
        $process->setTimeout(600); // 10 minutes timeout

        try {
            $process->mustRun(function ($type, $buffer) {
                if ($type === Process::OUT) {
                    $this->output->write($buffer);
                } else {
                    $this->output->write('<error>' . $buffer . '</error>');
                }
            });

            $this->info('✅ Database synchronization completed successfully!');
            return 0;
        } catch (ProcessFailedException $exception) {
            $this->error('❌ Database synchronization failed:');
            $this->error($exception->getMessage());
            return 1;
        }
    }

    /**
     * Get the path to a script file.
     */
    protected function getScriptPath(string $script): string
    {
        // First try published path
        $publishedPath = base_path("docker/scripts/{$script}");
        if (file_exists($publishedPath)) {
            return $publishedPath;
        }

        // Fallback to vendor path
        return __DIR__ . "/../../docker/scripts/{$script}";
    }
}
