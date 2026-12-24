## CHANGELOG.md

# Changelog

All notable changes to `flobbos/laravel-system-info` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-24

### Security

-   The endpoint refuses every request while no `SYSTEM_INFO_TOKEN` is configured. Before, a request without a token was let in.

### Added

-   `laravel-system-info:check-outdated` asks Composer for outdated packages. The scheduler runs it daily at 01:30 (`SYSTEM_INFO_CHECK_AT`).
-   `outdated_checked_at` and `outdated_error` in the response.
-   `SYSTEM_INFO_COMPOSER` sets the path to Composer.

### Changed

-   Installed packages are read from Composer's list in `vendor/`, so the endpoint no longer runs Composer. Entries carry `name` and `version` only.
-   `laravel-system-info:install` keeps an existing token unless called with `--force`.

## [1.0.2]

-   Fixed JSON output and removed unnecessary nested array

## [1.0.1]

-   Fixed system info display in json

## [1.0.0] - 2025-09-18

### Added

-   Initial release with /api/system-info endpoint for Laravel/PHP versions and packages.
-   Custom token middleware for authentication.
-   Install command to generate token and publish config.
-   Composer command execution for installed and outdated packages.
-   Compatibility with Laravel 9+.

[Unreleased]: https://github.com/flobbos/laravel-system-info/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/flobbos/laravel-system-info/releases/tag/v1.0.0
