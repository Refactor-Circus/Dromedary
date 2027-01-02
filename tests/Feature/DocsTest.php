<?php

declare(strict_types=1);

use RefactorCircus\Dromedary\Mcp\DromedaryServer;
use RefactorCircus\Dromedary\Support\Authorization\DromedaryAbilities;
use RefactorCircus\Keystone\Features\Features;

function readme(): string
{
    return (string) file_get_contents(dirname(__DIR__, 2).'/README.md');
}

it('documents every route and tool there is, and no other', function (): void {
    preg_match_all('/`(dromedary\.[a-z-]+\.[a-z]+)`/', readme(), $routes);
    preg_match_all('/`([a-z-]+-tool)`/', readme(), $tools);

    $served = array_values(array_filter(array_keys(app('router')->getRoutes()->getRoutesByName()), fn (string $name): bool => str_starts_with($name, 'dromedary.')));
    $documented = array_values(array_filter(array_unique($routes[1]), fn (string $name): bool => ! in_array($name, [...array_keys(DromedaryAbilities::ABILITIES), ...array_keys(app(Features::class)->all())], true) && ! config()->has($name)));

    expect($documented)->toEqualCanonicalizing($served)
        // Keen's history tool is documented too; it is not one Dromedary declares.
        ->and(array_values(array_diff(array_unique($tools[1]), ['list-dromedary-history-tool'])))->toEqualCanonicalizing(array_map(fn (string $tool): string => app($tool)->name(), DromedaryServer::TOOLS))
        ->and(readme())->toContain('`list-dromedary-history-tool`');
});

it('documents every ability and limit', function (): void {
    foreach (array_keys(DromedaryAbilities::ABILITIES) as $ability) {
        expect(readme())->toContain('`'.$ability.'`');
    }

    foreach (array_keys((array) config('dromedary.limits')) as $limit) {
        expect(readme())->toContain('`'.$limit.'`');
    }
});

it('names only config keys that exist', function (): void {
    preg_match_all('/`dromedary\.([a-z_.]+)`/', readme(), $keys);

    // Route names, abilities, feature flags and the Atrium widget share the `dromedary.` prefix with config keys.
    $names = [...array_keys(app('router')->getRoutes()->getRoutesByName()), ...array_keys(DromedaryAbilities::ABILITIES), ...array_keys(app(Features::class)->all()), 'dromedary.chart'];

    foreach (array_unique($keys[1]) as $key) {
        if (in_array('dromedary.'.$key, $names, true)) {
            continue;
        }

        expect(config()->has('dromedary.'.$key))->toBeTrue('README names `dromedary.'.$key.'`, which is not a config key.');
    }
});

it('says the database user must be read-only, and that data leaves the app', function (): void {
    expect(readme())
        ->toContain('SELECT-only user')
        ->toContain('required, not optional')
        ->toContain('Data leaves your application');
});

it('ships a boost skill, a changelog and agent notes', function (): void {
    $root = dirname(__DIR__, 2);

    expect((string) file_get_contents($root.'/resources/boost/skills/dromedary-development/SKILL.md'))->toContain('name: dromedary-development')->toContain('Dromedary::ask(')
        ->and((string) file_get_contents($root.'/CHANGELOG.md'))->toContain('v0.1.0')
        ->and((string) file_get_contents($root.'/AGENTS.md'))->toContain('## Role in the suite')
        ->and(is_link($root.'/CLAUDE.md') || is_file($root.'/CLAUDE.md'))->toBeTrue();
});

it('describes the v3 wiring: keen required and serving history, cortex pulling the tools', function (): void {
    expect(readme())
        ->toContain('refactor-circus/keen')
        ->toContain("Keen's migrations")
        ->toContain('`dromedary.audit.enabled`')
        ->toContain('`dromedary__')
        ->not->toContain('when installed');
});
