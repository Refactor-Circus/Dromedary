<?php

declare(strict_types=1);

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Feature;

it('defines a flag for each of its features', function (): void {
    expect(Feature::defined())->toContain('dromedary.api', 'dromedary.mcp', 'dromedary.history.api', 'dromedary.history.mcp', 'dromedary.cortex');
});

it('closes the api while its flag is off', function (): void {
    Feature::for(null)->deactivate('dromedary.api');
    Feature::for(null)->activate('dromedary.history.api');

    $route = Route::getRoutes()->getByName('dromedary.history.index');

    expect($route)->not->toBeNull();
    $this->actingAs(new User)->getJson('/'.$route?->uri())->assertNotFound()->assertJsonPath('message', 'Not found.');
});
