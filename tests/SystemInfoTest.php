<?php

namespace Flobbos\LaravelSystemInfo\Tests;

use Composer\InstalledVersions;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;

class SystemInfoTest extends TestCase
{
    private function info(?string $token = 'secret-token'): TestResponse
    {
        return $this->getJson('/api/system-info', $token === null ? [] : ['Authorization' => 'Bearer '.$token]);
    }

    private function outdated(array ...$packages): string
    {
        return json_encode(['installed' => $packages]);
    }

    private function installedVersion(string $package): string
    {
        return InstalledVersions::getPrettyVersion($package);
    }

    public function test_it_refuses_a_wrong_or_missing_token(): void
    {
        $this->info('wrong')->assertUnauthorized();
        $this->info(null)->assertUnauthorized();
    }

    public function test_it_refuses_everyone_while_no_token_is_configured(): void
    {
        foreach ([null, ''] as $unset) {
            config(['laravel-system-info.token' => $unset]);

            $this->info(null)->assertUnauthorized();
            $this->info('')->assertUnauthorized();
            $this->info('anything')->assertUnauthorized();
        }
    }

    public function test_it_reports_versions_and_installed_packages_without_running_composer(): void
    {
        $this->fakeComposer('[]');

        $response = $this->info()->assertOk()
            ->assertJsonPath('laravel_version', app()->version())
            ->assertJsonPath('php_version', PHP_VERSION);

        $installed = collect($response->json('installed_packages'))->pluck('version', 'name')->all();
        $this->assertSame($this->installedVersion('symfony/process'), $installed['symfony/process']);
        // Not packages of their own: the project itself, and what laravel/framework replaces.
        $this->assertArrayNotHasKey('flobbos/laravel-system-info', $installed);
        $this->assertArrayNotHasKey('illuminate/support', $installed);
        $this->assertFileDoesNotExist($this->scratch.'/composer-args');
    }

    public function test_it_says_when_outdated_packages_were_never_checked(): void
    {
        $response = $this->info()->assertOk()->assertJsonPath('outdated_packages', []);

        $this->assertArrayHasKey('outdated_checked_at', $response->json());
        $this->assertNull($response->json('outdated_checked_at'));
        $this->assertNull($response->json('outdated_error'));
    }

    public function test_the_check_stores_what_composer_reports(): void
    {
        Carbon::setTestNow('2026-12-24 01:30:00');
        $this->fakeComposer($this->outdated([
            'name' => 'symfony/process',
            'direct-dependency' => true,
            'homepage' => 'https://symfony.com',
            'version' => $this->installedVersion('symfony/process'),
            'latest' => 'v99.0.0',
            'latest-status' => 'update-possible',
            'abandoned' => false,
        ]), 0, 'Some warning');

        $this->artisan('laravel-system-info:check-outdated')->assertSuccessful();

        $this->assertStringStartsWith('outdated --format=json', File::get($this->scratch.'/composer-args'));
        $this->info()
            ->assertJsonPath('outdated_packages', [[
                'name' => 'symfony/process',
                'direct-dependency' => true,
                'version' => $this->installedVersion('symfony/process'),
                'latest' => 'v99.0.0',
                'latest-status' => 'update-possible',
                'abandoned' => false,
            ]])
            ->assertJsonPath('outdated_checked_at', Carbon::now()->toIso8601String())
            ->assertJsonPath('outdated_error', null);
    }

    public function test_a_failed_check_keeps_the_last_result_and_says_so(): void
    {
        Carbon::setTestNow('2026-12-23 01:30:00');
        $this->fakeComposer($this->outdated(['name' => 'symfony/process', 'version' => $this->installedVersion('symfony/process'), 'latest' => 'v99.0.0']));
        $this->artisan('laravel-system-info:check-outdated')->assertSuccessful();
        $checkedAt = Carbon::now()->toIso8601String();

        Carbon::setTestNow('2026-12-24 01:30:00');
        $this->fakeComposer('', 2, 'Could not reach https://user:pass@repo.example');
        $this->artisan('laravel-system-info:check-outdated')
            ->expectsOutputToContain('Could not reach')
            ->assertFailed();

        $response = $this->info()
            ->assertJsonPath('outdated_packages.0.latest', 'v99.0.0')
            ->assertJsonPath('outdated_checked_at', $checkedAt)
            ->assertJsonPath('outdated_error', 'composer outdated failed with exit code 2');
        $this->assertStringNotContainsString('user:pass', $response->getContent());
    }

    public function test_output_that_is_not_json_counts_as_failed(): void
    {
        $this->fakeComposer('PHP Warning: nope');

        $this->artisan('laravel-system-info:check-outdated')->assertFailed();

        $this->info()
            ->assertJsonPath('outdated_checked_at', null)
            ->assertJsonPath('outdated_error', 'composer outdated gave no usable answer');
    }

    public function test_packages_updated_or_removed_since_the_check_are_no_longer_outdated(): void
    {
        $this->fakeComposer($this->outdated(
            ['name' => 'symfony/process', 'version' => 'v0.1.0', 'latest' => $this->installedVersion('symfony/process')],
            ['name' => 'symfony/console', 'version' => 'v0.1.0', 'latest' => 'v99.0.0'],
            ['name' => 'gone/package', 'version' => '1.0.0', 'latest' => '2.0.0'],
        ));
        $this->artisan('laravel-system-info:check-outdated')->assertSuccessful();

        $this->info()
            ->assertJsonCount(1, 'outdated_packages')
            ->assertJsonPath('outdated_packages.0.name', 'symfony/console')
            ->assertJsonPath('outdated_packages.0.version', $this->installedVersion('symfony/console'));
    }

    public function test_the_check_is_scheduled_daily_at_the_configured_time(): void
    {
        $check = $this->scheduledCheck();

        $this->assertNotNull($check);
        $this->assertSame('30 1 * * *', $check->expression);
    }

    public function test_the_scheduled_check_can_be_switched_off(): void
    {
        config(['laravel-system-info.check_at' => null]);

        $this->assertNull($this->scheduledCheck());
    }

    private function scheduledCheck(): ?Event
    {
        return collect(app(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains((string) $event->command, 'laravel-system-info:check-outdated'));
    }
}
