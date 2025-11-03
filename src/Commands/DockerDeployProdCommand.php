<?php

namespace YourVendor\DockerForLaravel\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class DockerDeployProdCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:deploy-prod';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Deploy database to production environment';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->warn('⚠️  WARNING: This will overwrite the production database!');
        $this->warn('Make sure you have backed up your production data.');

        if (!$this->confirm('Do you want to continue with the deployment?')) {
            $this->info('Deployment cancelled.');
            return 0;
        }

        $scriptPath = $this->getScriptPath('deploy_prod.sh');

        if (!file_exists($scriptPath)) {
            $this->error("Script not found: {$scriptPath}");
            $this->warn('Make sure to publish the Docker assets first:');
            $this->warn('php artisan vendor:publish --provider="YourVendor\DockerForLaravel\DockerForLaravelServiceProvider" --tag=docker-config');
            return 1;
        }

        $this->info('🚀 Starting production deployment...');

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

            $this->info('✅ Production deployment completed successfully!');
            return 0;
        } catch (ProcessFailedException $exception) {
            $this->error('❌ Production deployment failed:');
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
