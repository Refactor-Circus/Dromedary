<?php

declare(strict_types=1);

use RefactorCircus\Dromedary\Dromedary;

it('resolves the singleton', function () {
    expect(app(Dromedary::class))->toBeInstanceOf(Dromedary::class);
});

it('returns the same instance from the container', function () {
    expect(app(Dromedary::class))->toBe(app(Dromedary::class));
});

it('merges the package config', function () {
    expect(config('dromedary.placeholder'))->toBe('default');
});

it('registers the artisan command', function () {
    $this->artisan('dromedary:placeholder')
        ->expectsOutputToContain('Dromedary placeholder command executed.')
        ->assertSuccessful();
});
