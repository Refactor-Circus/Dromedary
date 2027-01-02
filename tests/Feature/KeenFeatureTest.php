<?php

declare(strict_types=1);

use RefactorCircus\Keystone\Packages\PackageRegistry;

it('puts its audit behind a feature with one value for everyone', function (): void {
    $package = app(PackageRegistry::class)->get('dromedary');

    expect($package->features['keen'] ?? null)->toBe([
        'config' => 'audit.enabled', 'default' => true, 'everyone' => true, 'strict' => false,
    ]);

    config()->set('dromedary.audit', []);

    expect($package->active('keen'))->toBeTrue();

    config()->set('dromedary.audit.enabled', false);

    expect($package->active('keen'))->toBeFalse();
});
