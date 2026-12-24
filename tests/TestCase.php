<?php

namespace Flobbos\LaravelSystemInfo\Tests;

use Flobbos\LaravelSystemInfo\LaravelSystemInfoServiceProvider;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected string $scratch;

    protected function getPackageProviders($app): array
    {
        return [LaravelSystemInfoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->scratch = sys_get_temp_dir().'/laravel-system-info-'.bin2hex(random_bytes(6));
        mkdir($this->scratch.'/app', 0777, true);

        $app->useStoragePath($this->scratch);
        $app->useEnvironmentPath($this->scratch);
        $app['config']->set('laravel-system-info.token', 'secret-token');
    }

    protected function tearDown(): void
    {
        $scratch = $this->scratch;

        parent::tearDown();

        (new Filesystem)->deleteDirectory($scratch);
    }

    /**
     * Stand-in for Composer: a PHP script, like the real one, that answers with $output.
     */
    protected function fakeComposer(string $output, int $exitCode = 0, string $errors = ''): void
    {
        $path = $this->scratch.'/composer';

        File::put($path, "#!/usr/bin/env php\n<?php\n"
            .'file_put_contents('.var_export($this->scratch.'/composer-args', true).', implode(" ", array_slice($argv, 1)));'
            .'fwrite(STDERR, '.var_export($errors, true).');'
            .'echo '.var_export($output, true).';'
            ."exit({$exitCode});");
        chmod($path, 0755);

        config(['laravel-system-info.composer' => $path]);
    }
}
