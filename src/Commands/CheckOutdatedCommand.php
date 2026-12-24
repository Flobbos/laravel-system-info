<?php

namespace Flobbos\LaravelSystemInfo\Commands;

use Flobbos\LaravelSystemInfo\OutdatedPackages;
use Illuminate\Console\Command;
use RuntimeException;

class CheckOutdatedCommand extends Command
{
    protected $signature = 'laravel-system-info:check-outdated';

    protected $description = 'Ask Composer which packages are outdated and store the answer for the system info endpoint';

    public function handle(OutdatedPackages $outdated): int
    {
        try {
            $count = $outdated->check();
        } catch (RuntimeException $e) {
            $this->error('Could not check for outdated packages: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Outdated packages: {$count}");

        return self::SUCCESS;
    }
}
