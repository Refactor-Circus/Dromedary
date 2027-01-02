<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Facade;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Dromedary\Mcp\DromedaryServer;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Dromedary\Tests\Fixtures\Shop\Shop;
use RefactorCircus\Dromedary\Tests\PennantTestCase;
use RefactorCircus\Dromedary\Tests\TestCase;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Keystone\Testing\McpTools;
use RefactorCircus\Keystone\Testing\Parity;

uses(TestCase::class)->in('Feature');
uses(PennantTestCase::class)->in('Pennant');

/**
 * Lets a test boot the application again with config set before the
 * providers boot, for what Dromedary reads only at boot:
 *
 *     uses(RebootsWithConfig::class);
 *
 *     $this->rebootWith(['dromedary.mcp.web.enabled' => false]);
 */
trait RebootsWithConfig
{
    /** @var array<string, mixed> */
    private static array $bootConfig = [];

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        foreach (self::$bootConfig as $key => $value) {
            $app['config']->set($key, $value);
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function rebootWith(array $config): void
    {
        self::$bootConfig = $config;

        try {
            $this->refreshApplication();
        } finally {
            self::$bootConfig = [];

            Container::setInstance($this->app);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($this->app);
        }

        $this->cachedTestMigratorProcessors = [];
        $this->defineDatabaseMigrations();

        Shop::migrate();
    }
}

function user(string $name = 'Ada Lovelace'): User
{
    return User::forceCreate(['name' => $name, 'email' => str($name)->slug().'@example.com', 'password' => 'secret']);
}

/**
 * A user holding every Dromedary ability, as the built-in admin role does.
 */
function admin(string $name = 'Ada Lovelace'): User
{
    $user = user($name);
    $permissions = FakePermissions::install();

    foreach (array_keys(DromedaryAbilities::ABILITIES) as $ability) {
        $permissions->grant($user, $ability);
    }

    return $user;
}

/**
 * A user holding what the built-in member role does.
 */
function member(string $name = 'Grace Hopper', ?FakePermissions $permissions = null): User
{
    $user = user($name);
    $permissions ??= FakePermissions::install();

    foreach (DromedaryAbilities::MEMBER as $ability) {
        $permissions->grant($user, $ability);
    }

    return $user;
}

/**
 * Call a Dromedary MCP tool as a client does, with its output schema checked.
 *
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 */
function mcpTool(string $tool, array $arguments = []): TestResponse
{
    return McpTools::call(DromedaryServer::class, $tool, $arguments);
}

/**
 * Actions missing from the JSON API or MCP.
 *
 * @return array<string, array<int, string>>
 */
function parityGaps(): array
{
    $root = dirname(__DIR__).'/src';

    // What only the analysis itself does is no operation of the API: it
    // records its steps, settles its answer and stores its charts.
    $internal = array_fill_keys(['RecordStepAction', 'SettleAnswerAction', 'StoreChartAction', 'DeleteUnsavedChartsAction'], ['http', 'mcp']);

    return Parity::gaps($root.'/Domains/*/Actions/*.php', [
        'http' => $root.'/Domains/*/Http/Requests/*.php',
        'mcp' => $root.'/Domains/*/Mcp/Requests/*.php',
    ], $internal);
}

/**
 * Keen's history tool, which Dromedary's server adds, as a fresh context
 * offers it, or null while it is not offered.
 */
function dromedaryHistoryTool(): ?Tool
{
    $tool = (new DromedaryServer(new FakeTransporter))->createContext()->tools()
        ->first(fn (mixed $tool): bool => $tool instanceof Tool && $tool->name() === 'list-dromedary-history-tool');

    return $tool instanceof Tool ? $tool : null;
}
