<?php

namespace Flobbos\LaravelSystemInfo\Tests;

use Illuminate\Support\Facades\File;

class InstallCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeComposer('{"installed":[]}');
        config(['laravel-system-info.token' => null]);
    }

    protected function tearDown(): void
    {
        File::delete(config_path('laravel-system-info.php'));

        parent::tearDown();
    }

    private function env(): string
    {
        return File::get($this->scratch.'/.env');
    }

    public function test_it_adds_a_token_and_runs_the_first_check(): void
    {
        File::put($this->scratch.'/.env', 'APP_NAME=Test');

        $this->artisan('laravel-system-info:install')->assertSuccessful();

        $this->assertMatchesRegularExpression('/\AAPP_NAME=Test\nSYSTEM_INFO_TOKEN=\w{40}\n\z/', $this->env());
        $this->assertFileExists($this->scratch.'/composer-args');
    }

    public function test_a_second_run_keeps_the_token(): void
    {
        File::put($this->scratch.'/.env', "SYSTEM_INFO_TOKEN=keep-me\n");

        $this->artisan('laravel-system-info:install')->assertSuccessful();

        $this->assertSame("SYSTEM_INFO_TOKEN=keep-me\n", $this->env());
    }

    public function test_force_replaces_the_token_in_place(): void
    {
        File::put($this->scratch.'/.env', "SYSTEM_INFO_TOKEN=old\nAPP_NAME=Test\n");

        $this->artisan('laravel-system-info:install', ['--force' => true])->assertSuccessful();

        $this->assertMatchesRegularExpression('/\ASYSTEM_INFO_TOKEN=\w{40}\nAPP_NAME=Test\n\z/', $this->env());
    }

    public function test_an_empty_token_line_is_filled_in(): void
    {
        File::put($this->scratch.'/.env', "SYSTEM_INFO_TOKEN=\nAPP_NAME=Test\n");

        $this->artisan('laravel-system-info:install')->assertSuccessful();

        $this->assertMatchesRegularExpression('/\ASYSTEM_INFO_TOKEN=\w{40}\nAPP_NAME=Test\n\z/', $this->env());
    }

    public function test_a_failing_first_check_does_not_fail_the_install(): void
    {
        File::put($this->scratch.'/.env', '');
        $this->fakeComposer('', 1, 'no network');

        $this->artisan('laravel-system-info:install')->assertSuccessful();
    }
}
