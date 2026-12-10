<?php

declare(strict_types=1);

use RefactorCircus\Cortex\Domains\ConcreteAgent\Services\AgentRegistry;
use RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent;
use RefactorCircus\Dromedary\Facades\Dromedary;

uses(RebootsWithConfig::class);

it('does not register the analyst with cortex when the integration is off', function (): void {
    $this->rebootWith(['dromedary.cortex.enabled' => false]);

    expect(app(AgentRegistry::class)->has(AnalystAgent::NAME))->toBeFalse();
});

it('still answers with the integration off, with the prompt the analyst declares', function (): void {
    $this->rebootWith(['dromedary.cortex.enabled' => false]);

    AnalystAgent::fake(['Three products.']);

    expect(Dromedary::ask('shop', 'How many products?', admin())->refresh()->content)->toBe('Three products.')
        ->and((new AnalystAgent)->instructions())->toStartWith('You are a careful data analyst');
});
