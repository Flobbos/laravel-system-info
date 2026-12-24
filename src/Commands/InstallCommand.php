<?php

namespace Flobbos\LaravelSystemInfo\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class InstallCommand extends Command
{
    private const LINE = '/^SYSTEM_INFO_TOKEN=(.*)$/m';

    protected $signature = 'laravel-system-info:install {--force : Replace an existing token}';

    protected $description = 'Install Laravel System Info package';

    public function handle(): int
    {
        $path = $this->laravel->environmentFilePath();
        $env = File::exists($path) ? File::get($path) : '';
        $current = preg_match(self::LINE, $env, $match) ? trim($match[1]) : '';

        if ($current !== '' && ! $this->option('force')) {
            $this->info('SYSTEM_INFO_TOKEN is already set in .env and stays as it is. Use --force to replace it.');
        } else {
            $token = Str::random(40);
            File::put($path, $this->withToken($env, $token));
            $this->info('Generated API token: '.$token);
            $this->info('Copy it to ServerSync. If the config is cached, run "php artisan config:cache" again.');
        }

        $this->call('vendor:publish', ['--tag' => 'laravel-system-info-config']);

        // A first answer right away; if it fails, the scheduled check tries again.
        $this->call('laravel-system-info:check-outdated');

        return self::SUCCESS;
    }

    private function withToken(string $env, string $token): string
    {
        $line = 'SYSTEM_INFO_TOKEN='.$token;

        if (preg_match(self::LINE, $env)) {
            return preg_replace(self::LINE, $line, $env);
        }

        return ($env === '' ? '' : rtrim($env, "\r\n")."\n").$line."\n";
    }
}
