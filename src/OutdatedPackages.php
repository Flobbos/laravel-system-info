<?php

namespace Flobbos\LaravelSystemInfo;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Asks Composer which packages are outdated and keeps the answer in storage. Composer takes
 * seconds to minutes, so this runs from the scheduler and the endpoint only reads the result.
 */
class OutdatedPackages
{
    private const FIELDS = ['name', 'version', 'latest', 'latest-status', 'direct-dependency', 'abandoned'];

    private InstalledPackages $installed;

    public function __construct(InstalledPackages $installed)
    {
        $this->installed = $installed;
    }

    /**
     * Ask Composer and store the answer. A failed check keeps the last result and notes the failure.
     *
     * @return int number of outdated packages
     *
     * @throws RuntimeException with Composer's own error output, which is not stored
     */
    public function check(): int
    {
        $process = new Process($this->command(), base_path(), $this->environment(), null, 600);

        try {
            $process->run();
        } catch (Throwable $e) {
            $this->storeFailure('composer outdated could not be run');

            throw new RuntimeException($e->getMessage(), 0, $e);
        }

        if (! $process->isSuccessful()) {
            $this->storeFailure('composer outdated failed with exit code '.$process->getExitCode());

            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Composer gave no reason.');
        }

        $answer = json_decode($process->getOutput(), true);

        if (! is_array($answer)) {
            $this->storeFailure('composer outdated gave no usable answer');

            throw new RuntimeException('Composer did not answer with JSON.');
        }

        $packages = array_map(
            fn (array $package) => Arr::only($package, self::FIELDS),
            array_values(array_filter((array) ($answer['installed'] ?? []), 'is_array'))
        );

        $this->store(['packages' => $packages, 'checked_at' => Carbon::now()->toIso8601String(), 'error' => null]);

        return count($packages);
    }

    /**
     * The last result, without packages that were updated or removed since.
     *
     * @return array{packages: list<array<string, mixed>>, checked_at: ?string, error: ?string}
     */
    public function latest(): array
    {
        $stored = $this->stored();
        $installed = $this->installed->versions();
        $packages = [];

        foreach ($stored['packages'] as $package) {
            $version = $installed[$package['name'] ?? ''] ?? null;

            if ($version === null) {
                continue;
            }

            $changed = $version !== ($package['version'] ?? null);

            if ($changed && version_compare(ltrim($version, 'v'), ltrim((string) ($package['latest'] ?? ''), 'v'), '>=')) {
                continue;
            }

            $packages[] = array_merge($package, ['version' => $version]);
        }

        return array_merge($stored, ['packages' => $packages]);
    }

    /**
     * @return list<string>
     */
    private function command(): array
    {
        $composer = $this->composer();
        $command = [$composer, 'outdated', '--format=json', '--no-interaction', '--no-ansi'];

        // Composer is a PHP script that starts whatever "php" comes first in the path. On hosts
        // with several versions that can be the wrong one, so use the one running this command.
        $firstLine = is_readable($composer) ? (string) strtok((string) file_get_contents($composer, false, null, 0, 200), "\n") : '';
        $php = strpos($firstLine, 'php') !== false ? (new PhpExecutableFinder)->find(false) : false;

        return $php ? array_merge([$php], $command) : $command;
    }

    private function composer(): string
    {
        if ($configured = config('laravel-system-info.composer')) {
            return $configured;
        }

        $candidates = [
            base_path('composer.phar'),
            base_path('composer'),
            '/usr/local/bin/composer',
            '/usr/bin/composer',
            '/opt/cpanel/composer/bin/composer',
            '/opt/homebrew/bin/composer',
        ];

        foreach ($candidates as $path) {
            // Silenced: open_basedir turns a look outside it into a warning.
            if (@is_file($path) && @is_readable($path)) {
                return $path;
            }
        }

        return 'composer';
    }

    /**
     * Composer needs a home. The user's own one is kept where there is one: it holds the logins
     * for private repositories.
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        return getenv('COMPOSER_HOME') || getenv('HOME')
            ? []
            : ['COMPOSER_HOME' => storage_path('app/laravel-system-info/composer')];
    }

    private function stored(): array
    {
        $stored = File::exists($this->path()) ? json_decode(File::get($this->path()), true) : null;

        return [
            'packages' => array_values(array_filter((array) ($stored['packages'] ?? []), 'is_array')),
            'checked_at' => $stored['checked_at'] ?? null,
            'error' => $stored['error'] ?? null,
        ];
    }

    private function store(array $result): void
    {
        File::ensureDirectoryExists(dirname($this->path()));
        File::replace($this->path(), json_encode($result));
    }

    private function storeFailure(string $error): void
    {
        $this->store(array_merge($this->stored(), ['error' => $error]));
    }

    private function path(): string
    {
        return storage_path('app/laravel-system-info/outdated.json');
    }
}
