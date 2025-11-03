<?php

namespace YourVendor\DockerForLaravel\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class DockerRebuildCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'docker:rebuild';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rebuild Docker containers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Rebuilding Docker containers...');

        $process = new Process(['docker', 'compose', 'up', '-d', '--build']);
        $process->setWorkingDirectory(base_path());
        $process->setTimeout(600); // 10 minutes timeout for build

        try {
            $process->mustRun(function ($type, $buffer) {
                if ($type === Process::OUT) {
                    $this->output->write($buffer);
                } else {
                    $this->output->write('<error>' . $buffer . '</error>');
                }
            });

            $this->info('✅ Docker containers rebuilt successfully!');
            return 0;
        } catch (ProcessFailedException $exception) {
            $this->error('❌ Failed to rebuild Docker containers:');
            $this->error($exception->getMessage());
            return 1;
        }
    }
}
