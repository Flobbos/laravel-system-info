<?php

namespace Flobbos\LaravelSystemInfo;

use Composer\InstalledVersions;

/**
 * What is installed, from the list Composer writes into vendor/ on every install.
 * Runs no process, so it works on hosts that forbid PHP to start one.
 */
class InstalledPackages
{
    /**
     * @return array<string, string> version by package name
     */
    public function versions(): array
    {
        $root = InstalledVersions::getRootPackage()['name'];
        $versions = [];

        foreach (InstalledVersions::getInstalledPackages() as $name) {
            // Without a version it is only replaced or provided by another package.
            $version = $name === $root ? null : InstalledVersions::getPrettyVersion($name);

            if ($version !== null) {
                $versions[$name] = $version;
            }
        }

        ksort($versions);

        return $versions;
    }
}
