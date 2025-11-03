<?php

namespace YourVendor\DockerForLaravel\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class DockerStartCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:start';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Start Docker containers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🐳 Starting Docker containers...');

        $process = new Process(['docker', 'compose', 'up', '-d']);
        $process->setWorkingDirectory(base_path());
        $process->setTimeout(300); // 5 minutes timeout

        try {
            $process->mustRun(function ($type, $buffer) {
                if ($type === Process::OUT) {
                    $this->output->write($buffer);
                } else {
                    $this->output->write('<error>' . $buffer . '</error>');
                }
            });

            $this->info('✅ Docker containers started successfully!');
            $this->showAccessInfo();
            return 0;
        } catch (ProcessFailedException $exception) {
            $this->error('❌ Failed to start Docker containers:');
            $this->error($exception->getMessage());
            return 1;
        }
    }

    /**
     * Show access information.
     */
    protected function showAccessInfo()
    {
        $envPath = base_path('.env');
        $port = 8080; // default

        if (file_exists($envPath)) {
            $envContent = file_get_contents($envPath);
            if (preg_match('/APP_PORT=(\d+)/', $envContent, $matches)) {
                $port = $matches[1];
            }
        }

        $this->info("🌐 Application accessible at: http://localhost:{$port}");
    }
}
