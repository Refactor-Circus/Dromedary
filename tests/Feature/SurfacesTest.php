<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use RefactorCircus\Dromedary\Mcp\DromedaryServer;

it('serves exactly these routes', function (): void {
    $routes = [];

    foreach (app('router')->getRoutes()->getRoutesByName() as $name => $route) {
        /** @var Route $route */
        if (str_starts_with($name, 'dromedary.')) {
            $routes[$name] = implode('|', array_diff($route->methods(), ['HEAD'])).' '.$route->uri();
        }
    }

    ksort($routes);

    expect($routes)->toBe([
        'dromedary.answers.cancel' => 'POST api/dromedary/answers/{answer}/cancel',
        'dromedary.answers.show' => 'GET api/dromedary/answers/{answer}',
        'dromedary.answers.verify' => 'POST api/dromedary/answers/{answer}/verify',
        'dromedary.charts.show' => 'GET api/dromedary/charts/{chart}',
        'dromedary.conversations.destroy' => 'DELETE api/dromedary/conversations/{conversation}',
        'dromedary.conversations.index' => 'GET api/dromedary/conversations',
        'dromedary.conversations.show' => 'GET api/dromedary/conversations/{conversation}',
        'dromedary.conversations.store' => 'POST api/dromedary/conversations',
        'dromedary.dashboards.destroy' => 'DELETE api/dromedary/dashboards/{dashboard}',
        'dromedary.dashboards.index' => 'GET api/dromedary/dashboards',
        'dromedary.dashboards.pin' => 'POST api/dromedary/dashboards/{dashboard}/charts',
        'dromedary.dashboards.show' => 'GET api/dromedary/dashboards/{dashboard}',
        'dromedary.dashboards.store' => 'POST api/dromedary/dashboards',
        'dromedary.dashboards.unpin' => 'DELETE api/dromedary/dashboards/{dashboard}/charts/{chart}',
        'dromedary.dashboards.update' => 'PATCH api/dromedary/dashboards/{dashboard}',
        'dromedary.definitions.destroy' => 'DELETE api/dromedary/definitions/{definition}',
        'dromedary.definitions.index' => 'GET api/dromedary/sources/{source}/definitions',
        'dromedary.definitions.show' => 'GET api/dromedary/definitions/{definition}',
        'dromedary.definitions.store' => 'POST api/dromedary/sources/{source}/definitions',
        'dromedary.definitions.update' => 'PATCH api/dromedary/definitions/{definition}',
        // Keen's, served for Dromedary while it audits.
        'dromedary.history.index' => 'GET api/dromedary/history',
        'dromedary.sources.index' => 'GET api/dromedary/sources',
        'dromedary.sources.show' => 'GET api/dromedary/sources/{source}',
        'dromedary.table-notes.destroy' => 'DELETE api/dromedary/table-notes/{tableNote}',
        'dromedary.table-notes.index' => 'GET api/dromedary/sources/{source}/table-notes',
        'dromedary.table-notes.store' => 'POST api/dromedary/sources/{source}/table-notes',
        'dromedary.table-notes.update' => 'PATCH api/dromedary/table-notes/{tableNote}',
        'dromedary.verified-queries.destroy' => 'DELETE api/dromedary/verified-queries/{verifiedQuery}',
        'dromedary.verified-queries.index' => 'GET api/dromedary/sources/{source}/verified-queries',
        'dromedary.verified-queries.show' => 'GET api/dromedary/verified-queries/{verifiedQuery}',
        'dromedary.verified-queries.store' => 'POST api/dromedary/sources/{source}/verified-queries',
        'dromedary.verified-queries.update' => 'PATCH api/dromedary/verified-queries/{verifiedQuery}',
    ]);
});

it('serves exactly these tools', function (): void {
    $names = array_map(fn (string $tool): string => app($tool)->name(), DromedaryServer::TOOLS);

    sort($names);

    expect($names)->toBe([
        'ask-question-tool', 'cancel-answer-tool', 'create-dashboard-tool', 'create-definition-tool', 'create-table-note-tool',
        'create-verified-query-tool', 'delete-conversation-tool', 'delete-dashboard-tool', 'delete-definition-tool',
        'delete-table-note-tool', 'delete-verified-query-tool', 'list-conversations-tool', 'list-dashboards-tool',
        'list-definitions-tool', 'list-sources-tool', 'list-table-notes-tool', 'list-verified-queries-tool', 'pin-chart-tool',
        'show-answer-tool', 'show-chart-tool', 'show-conversation-tool', 'show-dashboard-tool', 'show-definition-tool',
        'show-source-tool', 'show-verified-query-tool', 'unpin-chart-tool', 'update-dashboard-tool', 'update-definition-tool',
        'update-table-note-tool', 'update-verified-query-tool', 'verify-answer-tool',
    ]);
});

it('has no view, translation or atrium php', function (): void {
    $files = iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/src', FilesystemIterator::SKIP_DOTS)));

    foreach ($files as $file) {
        expect((string) file_get_contents($file->getPathname()))->not->toContain('RefactorCircus\Atrium', $file->getPathname());
    }

    expect(dirname(__DIR__, 2).'/resources/views')->not->toBeDirectory()
        ->and(dirname(__DIR__, 2).'/lang')->not->toBeDirectory();
});
