<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class DeployCommandTest extends TestCase
{
    /** @var array<int, string> */
    private array $ran = [];

    private string $envDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envDirectory = sys_get_temp_dir() . '/ediary-deploy-' . bin2hex(random_bytes(6));
        File::makeDirectory($this->envDirectory);
        File::put($this->envDirectory . '/.env', '');
        $this->app->useEnvironmentPath($this->envDirectory);

        $this->standIn('optimize:clear {--except=}');
        $this->standIn('migrate {--force}');
        $this->standIn('optimize');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->envDirectory);

        parent::tearDown();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function otherPlaces(): array
    {
        return ['a developer' => ['local'], 'the tests' => ['testing']];
    }

    #[Test]
    public function on_the_server_it_clears_the_caches_migrates_and_caches_again(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->artisan('app:deploy')->assertSuccessful();

        $this->assertSame(['optimize:clear --except=cache', 'migrate --force=1', 'optimize'], $this->ran);
    }

    #[Test]
    #[DataProvider('otherPlaces')]
    public function it_does_nothing_on_other_machines(string $environment): void
    {
        $this->app->detectEnvironment(fn (): string => $environment);

        $this->artisan('app:deploy')->assertSuccessful();

        $this->assertSame([], $this->ran);
    }

    /**
     * Without a .env Laravel calls itself production: that is CI or a fresh clone, not the server.
     */
    #[Test]
    public function it_does_nothing_before_there_is_an_env_file(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        File::delete($this->envDirectory . '/.env');

        $this->artisan('app:deploy')->assertSuccessful();

        $this->assertSame([], $this->ran);
    }

    #[Test]
    public function a_failed_step_stops_the_deploy(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        $this->standIn('migrate {--force}', exitCode: 1);

        $this->expectExceptionObject(new RuntimeException('The deploy stopped: "migrate" failed.'));

        try {
            $this->artisan('app:deploy')->run();
        } finally {
            $this->assertNotContains('optimize', $this->ran);
        }
    }

    #[Test]
    public function composer_runs_it_after_both_install_and_update(): void
    {
        $scripts = File::json(base_path('composer.json'))['scripts'];

        $this->assertSame('@php artisan app:deploy --ansi', $scripts['post-install-cmd']);
        $this->assertSame('@php artisan app:deploy --ansi', $scripts['post-update-cmd']);
    }

    /**
     * Takes a real command's place, so a test never touches this copy's caches or database.
     */
    private function standIn(string $signature, int $exitCode = 0): void
    {
        // Laravel binds the closure to the command, so the list goes in by reference.
        $ran = &$this->ran;
        $command = new ClosureCommand($signature, function () use (&$ran, $exitCode): int {
            /** @var ClosureCommand $this */
            $options = array_filter(array_intersect_key($this->options(), ['except' => 1, 'force' => 1]));
            $ran[] = mb_trim($this->getName() . ' ' . implode(' ', array_map(fn (string $name, mixed $value): string => "--{$name}={$value}", array_keys($options), $options)));

            return $exitCode;
        });

        $this->app->make(Kernel::class)->registerCommand($command);
    }
}
