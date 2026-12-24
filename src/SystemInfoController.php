<?php

namespace Flobbos\LaravelSystemInfo;

class SystemInfoController
{
    public function index(InstalledPackages $installed, OutdatedPackages $outdated): array
    {
        $versions = $installed->versions();
        $check = $outdated->latest();

        return [
            'laravel_version' => app()->version(),
            'php_version' => PHP_VERSION,
            'installed_packages' => array_map(
                fn (string $name, string $version) => ['name' => $name, 'version' => $version],
                array_keys($versions),
                $versions
            ),
            'outdated_packages' => $check['packages'],
            'outdated_checked_at' => $check['checked_at'],
            'outdated_error' => $check['error'],
        ];
    }
}
