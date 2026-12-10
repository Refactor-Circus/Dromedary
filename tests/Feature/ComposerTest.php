<?php

declare(strict_types=1);

/**
 * @return array<string, mixed>
 */
function composerManifest(): array
{
    /** @var array<string, mixed> $manifest */
    $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);

    return $manifest;
}

it('requires what the spec names and nothing else', function (): void {
    // CI's matrix pins the framework and adds Testbench to `require` before
    // it installs, so the framework's constraint and that entry are its own.
    $require = (array) composerManifest()['require'];
    unset($require['orchestra/testbench']);

    expect(array_keys($require))->toBe(['php', 'laravel/ai', 'laravel/framework', 'laravel/mcp', 'laravel/passport', 'refactor-circus/cortex', 'refactor-circus/keen', 'refactor-circus/keystone'])
        ->and(array_diff_key($require, ['laravel/framework' => true]))->toBe([
            'php' => '^8.5',
            'laravel/ai' => '^1.2',
            'laravel/mcp' => '^1.0.1',
            'laravel/passport' => '^13.12',
            'refactor-circus/cortex' => '^3.0',
            'refactor-circus/keen' => '^3.0',
            'refactor-circus/keystone' => '^3.0',
        ]);
});

it('names neither atrium nor impex anywhere', function (string $section): void {
    expect((array) (composerManifest()[$section] ?? []))
        ->not->toHaveKey('refactor-circus/atrium')
        ->not->toHaveKey('refactor-circus/impex');
})->with(['require', 'require-dev', 'suggest', 'conflict']);

it('has no atrium or impex repository', function (): void {
    $urls = array_map(fn (mixed $repository): string => (string) ((array) $repository)['url'], (array) (composerManifest()['repositories'] ?? []));

    expect(array_values(array_filter($urls, fn (string $url): bool => stripos($url, 'atrium') !== false || stripos($url, 'impex') !== false)))->toBe([]);
});

it('installs its suite packages from their repositories', function (): void {
    $urls = array_map(fn (mixed $repository): string => (string) ((array) $repository)['url'], (array) composerManifest()['repositories']);

    expect($urls)->toBe([
        'https://github.com/Refactor-Circus/Keystone.git',
        'https://github.com/Refactor-Circus/Cortex.git',
        'https://github.com/Refactor-Circus/Keen.git',
        'https://github.com/Refactor-Circus/Ringside.git',
        'https://github.com/Refactor-Circus/Standards.git',
        'https://github.com/Refactor-Circus/Stretch.git',
    ]);
});

it('runs the suite gate with composer test', function (): void {
    $scripts = (array) composerManifest()['scripts'];

    expect(array_values((array) $scripts['test']))->toBe(['@analyse', '@lint:check', '@test:types', '@test:unit'])
        ->and($scripts)->toHaveKeys(['local:install', 'local:update', 'client:generate']);
});

it('keeps node out of composer test', function (): void {
    $scripts = (array) composerManifest()['scripts'];

    expect(array_values((array) $scripts['test']))->not->toContain('@client:generate');
});

it('declares only its built front-end module in extra.atrium', function (): void {
    expect((array) ((array) composerManifest()['extra'])['atrium'])->toBe([
        'key' => 'dromedary',
        'integration' => 'dist/atrium/integration.json',
        'scripts' => ['dist/atrium/atrium.js'],
        'styles' => ['dist/atrium/atrium.css'],
    ]);
});

it('ships the built module, the document and the client in git archives, but not the module sources', function (): void {
    $ignored = [];

    foreach (array_map(trim(...), file(dirname(__DIR__, 2).'/.gitattributes') ?: []) as $line) {
        if (str_contains($line, 'export-ignore')) {
            $ignored[] = trim((string) strtok($line, " \t"), '/');
        }
    }

    expect($ignored)->toContain('atrium')
        ->not->toContain('dist')
        ->not->toContain('client')
        ->not->toContain('openapi.json');
});
