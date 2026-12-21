<?php

declare(strict_types=1);

use RefactorCircus\Dromedary\Support\Tables;
use RefactorCircus\Keystone\Testing\Arch;

const DROMEDARY_DOMAINS = __DIR__.'/../src/Domains';

arch()->preset()->php();

// The preset scans every `RefactorCircus\` namespace, so it reaches Stretch's
// cache key, which hashes with sha1 and is no secret.
arch()->preset()->security()->ignoring('RefactorCircus\Stretch\Domains\Query\Concerns\IsCacheable');

arch('it will not use dd(), ddd(), env(), or exit()')
    ->expect(['dd', 'ddd', 'env', 'exit'])
    ->each->not->toBeUsed();

arch('the package source declares strict types')
    ->expect('RefactorCircus\Dromedary')
    ->toUseStrictTypes();

arch('nothing names what Keystone 3 moved to Keen and Cortex')
    ->expect(function (): array {
        $moved = [
            'RefactorCircus\\Keystone\\Audit\\', 'RefactorCircus\\Keystone\\Cortex\\', 'RefactorCircus\\Keystone\\Contracts\\UnauditedActionEvent',
            'ListHistoryTool', 'withoutHistory', 'loadHistoryRoutes', 'registerCortex', '->audits()', 'CortexIntegration',
        ];
        $found = [];

        foreach ([dirname(__DIR__).'/src', dirname(__DIR__).'/config'] as $directory) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
                $source = (string) file_get_contents((string) $file);

                foreach ($moved as $name) {
                    if (str_contains($source, $name)) {
                        $found[] = $file->getFilename().': '.$name;
                    }
                }
            }
        }

        return $found;
    })
    ->toBeEmpty();

arch()->preset()->refactorCircus();

arch('nothing uses Atrium')
    ->expect('RefactorCircus\Dromedary')
    ->not->toUse('RefactorCircus\Atrium');

arch('nothing uses Scramble, which only the workbench configures')
    ->expect('RefactorCircus\Dromedary')
    ->not->toUse('Dedoc\Scramble');

arch('actions are final classes')
    ->expect(Arch::domainNamespaces('RefactorCircus\Dromedary', DROMEDARY_DOMAINS, 'Actions'))
    ->classes()
    ->toBeFinal();

arch('actions take their input as Data objects, not arrays')
    ->expect(fn (): array => array_values(array_filter(
        array_map(function (string $action): ?string {
            // Dromedary's actions extend Keystone's Action, whose `execute()`
            // forwards to the action's own `handle()`.
            foreach ((new ReflectionMethod($action, 'handle'))->getParameters() as $parameter) {
                $type = $parameter->getType();

                if ($type instanceof ReflectionNamedType && $type->getName() === 'array' && in_array($parameter->getName(), ['data', 'filters', 'input', 'attributes', 'values'], true)) {
                    return $action.'::handle($'.$parameter->getName().')';
                }
            }

            return null;
        }, Arch::domainClasses('RefactorCircus\Dromedary', DROMEDARY_DOMAINS, 'Actions')),
    )))
    ->toBeEmpty();

arch('action input validates itself')
    ->expect(fn (): array => Arch::dataWithoutRules(Arch::domainClasses('RefactorCircus\Dromedary', DROMEDARY_DOMAINS, 'Data')))
    ->toBeEmpty();

arch('every action is reachable from the HTTP API and MCP')
    ->expect(fn (): array => parityGaps())
    ->toBeEmpty();

arch('every action dispatches a starting and a finished event')
    ->expect(fn (): array => Arch::actionEventGaps(DROMEDARY_DOMAINS.'/*/Actions/*.php'))
    ->toBeEmpty();

arch('actions write inside a transaction')
    ->expect(fn (): array => Arch::writesOutsideTransactions(DROMEDARY_DOMAINS.'/*/Actions/*.php'))
    ->toBeEmpty();

arch('every model fires an event for every lifecycle hook')
    ->expect(fn (): array => Arch::modelEventGaps(Arch::domainClasses('RefactorCircus\\Dromedary', DROMEDARY_DOMAINS, 'Models')))
    ->toBeEmpty();

arch('requests validate once, with the Data rules, and build from what they validated')
    ->expect(fn (): array => array_values(array_filter(
        [...(array) glob(DROMEDARY_DOMAINS.'/*/Http/Requests/*.php'), ...(array) glob(DROMEDARY_DOMAINS.'/*/Mcp/Requests/*.php')],
        fn (string $path): bool => str_contains((string) file_get_contents($path), 'Data::from('),
    )))
    ->toBeEmpty();

arch('every model has a policy in dromedary.policies')
    ->expect(fn (): array => Arch::modelsWithoutPolicies(
        Arch::domainClasses('RefactorCircus\\Dromedary', DROMEDARY_DOMAINS, 'Models'),
        (require __DIR__.'/../config/dromedary.php')['policies'],
    ))
    ->toBeEmpty();

arch('tables are named through Tables, never as literals')
    ->expect(fn (): array => Arch::literalTableNames(
        [...array_values(array_filter(
            array_map(fn (SplFileInfo $file): string => $file->getPathname(), iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../src', FilesystemIterator::SKIP_DOTS)))),
            fn (string $path): bool => str_ends_with($path, '.php') && ! str_ends_with(str_replace('\\', '/', $path), 'Support/Tables.php'),
        )), ...(array) glob(__DIR__.'/../database/migrations/*.php')],
        array_values(Tables::DEFAULTS),
    ))
    ->toBeEmpty();
