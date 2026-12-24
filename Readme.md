# Laravel System Info

![Laravel System Info](img/laravel-system-info.png)

A minimalist Laravel package to expose system information (Laravel version, PHP version, installed packages, and outdated packages) via a secure API endpoint. This package is designed to allow centralized monitoring of Laravel sites. It uses its own token-based authentication middleware, independent of Sanctum or other auth systems.

The package supports Laravel 9+ for the moment.

## Installation

1. Require the package via Composer:

    ```
    composer require flobbos/laravel-system-info
    ```

2. Install the package (generates a token and publishes config):

    ```
    php artisan laravel-system-info:install
    ```

    This adds `SYSTEM_INFO_TOKEN=your-generated-token` to your .env file, publishes `config/laravel-system-info.php` and checks for outdated packages once. Copy the token to your ServerSync dashboard for API authentication. If you cache the config, run `php artisan config:cache` again afterwards.

3. Make sure Laravel's scheduler runs on the server (`* * * * * php artisan schedule:run`). It checks for outdated packages every day.

### Updating from 1.0

No changes are needed in your app. Until the first check has run, `outdated_packages` is empty and `outdated_checked_at` is `null`. To fill it right away:

```
php artisan laravel-system-info:check-outdated
```

## Usage

-   The package adds a `/api/system-info` endpoint, protected by the generated token.
-   Fetch info with a GET request using Bearer auth:

    ```
    curl -H "Authorization: Bearer your-token" https://your-laravel-site.com/api/system-info
    ```

-   Response example:

    ```json
    {
    	"laravel_version": "11.0.0",
    	"php_version": "8.3.1",
    	"installed_packages": [
    		{
    			"name": "laravel/framework",
    			"version": "11.0.0"
    			// ... other packages
    		}
    	],
    	"outdated_packages": [
    		{
    			"name": "some/package",
    			"version": "1.0.0",
    			"latest": "1.1.0",
    			"latest-status": "semver-safe-update",
    			"direct-dependency": true,
    			"abandoned": false
    		}
    	],
    	"outdated_checked_at": "2026-12-24T01:30:04+01:00",
    	"outdated_error": null
    }
    ```

-   Installed packages are read from Composer's own list on every request. Outdated packages come from the last daily check, because asking Composer takes too long for a request. `outdated_checked_at` says when that was (`null`: never), and `outdated_error` is set if the last check failed. The result of the check before it is kept.

-   You can use this endpoint to fetch and display info for Laravel sites.

## Configuration

-   `config/laravel-system-info.php`:

    ```php
    <?php

    return [
        // Without a token the endpoint refuses every request.
        'token' => env('SYSTEM_INFO_TOKEN'),
        // Daily check for outdated packages; null switches it off.
        'check_at' => env('SYSTEM_INFO_CHECK_AT', '01:30'),
        // Path to Composer, if it is not found on its own.
        'composer' => env('SYSTEM_INFO_COMPOSER'),
    ];
    ```

-   Replace the token with `php artisan laravel-system-info:install --force`. Without `--force`, an existing token stays as it is.

## Security

-   The endpoint is protected by a custom middleware checking the Bearer token from .env. Without a configured token it refuses every request. Versions before 1.1.0 let requests without a token in when none was configured, so update them.
-   Ensure `APP_DEBUG=false` in production to avoid exposing sensitive info on errors.
-   The endpoint starts no processes. Only the scheduled check runs Composer (`composer outdated`).

## Compatibility

-   Laravel 9.0 and above.

## License

MIT License. See [LICENSE](LICENSE) for more information.
