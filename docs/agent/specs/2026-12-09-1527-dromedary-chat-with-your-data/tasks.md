# Tasks: Dromedary

All groups build in `Dromedary/` (package: Dromedary), scaffolded by `ringside new-package` from `meta.yml` before Group 1. Keystone and Cortex are at released versions, so no `composer.local.json` override is needed beyond `composer local:install` for sibling symlinks.

## Group 1: Wire the package into the suite
package: Dromedary
depends on: none
files: composer.json, bin/composer-local.php, bin/client-stamp.php, testbench.yaml, phpunit.xml.dist, phpstan.neon.dist, phpstan.windows.neon, pint.json, .gitignore, .gitattributes, .editorconfig, .github/**, tests/Pest.php, tests/TestCase.php, tests/ArchTest.php, tests/Feature/ComposerTest.php, AGENTS.md, CLAUDE.md, ring-master.yml, docs/agent/standards-feedback.md, workbench/**
criteria: 1, 3

- [x] 1.1 Write tests/Feature/ComposerTest.php for criterion 1 (requires, no atrium/impex, VCS repositories, Keen's scripts).
- [x] 1.2 Write composer.json and copy Keen's bin scripts, testbench.yaml, phpunit, phpstan, pint, .gitattributes, .editorconfig, workbench and workflows with names changed to Dromedary.
- [x] 1.3 Write tests/Pest.php, tests/TestCase.php on Keen's shape (Passport `api` guard, Cortex and Dromedary providers, Cortex + Dromedary migrations, in-memory sqlite plus a second `shop` sqlite connection, queue sync) and tests/ArchTest.php per criterion 3.
- [x] 1.4 Run `vendor/bin/ringside install` and `sync`; write AGENTS.md with "Role in the suite", symlink CLAUDE.md, log the uuid departure in docs/agent/standards-feedback.md.
- [x] 1.5 Run vendor/bin/pest; all green.

## Group 2: Package shape, config, models and migrations
package: Dromedary
depends on: 1
files: config/dromedary.php, src/Dromedary.php, src/DromedaryServiceProvider.php, src/Facades/Dromedary.php, src/Support/Tables.php, src/Support/Authorization/DromedaryAbilities.php, src/Exceptions/**, src/Mcp/DromedaryServer.php, src/Domains/DomainServiceProvider.php, src/Domains/*/*ServiceProvider.php, src/Domains/*/Models/**, src/Domains/*/Enums/**, src/Domains/*/Events/*{Creating,Created,Updating,Updated,Saving,Saved,Deleting,Deleted,Retrieved,Replicating}Event.php, src/Domains/*/Policies/**, database/migrations/**, database/factories/**, tests/Feature/ConfigPatternTest.php, tests/Feature/TablesTest.php, tests/Feature/PolicyTest.php, tests/Feature/DromedaryAbilitiesTest.php, tests/Feature/ModelEventsTest.php, tests/Feature/PackageTest.php (renamed tables)
criteria: 2, 28

- [x] 2.1 Write tests: package registered as `dromedary`; config shape and every default of criterion 2; migration columns and indexes; getTable() from dromedary.tables and the renamed-tables mode; lifecycle events for the eight models; abilities and policies of criterion 28 with FakePermissions.
- [x] 2.2 Write config/dromedary.php with banners.
- [x] 2.3 Implement the provider, entry point and facade shell, Tables, abilities, the exception base, DomainServiceProvider and the five domain providers.
- [x] 2.4 Implement the eight models with enums, lifecycle events, policies, factories and the create migration.
- [x] 2.5 Run vendor/bin/pest; all green.

## Group 3: Sources and read-only execution
package: Dromedary
depends on: 2
files: src/Domains/Source/Support/**, src/Domains/Source/Contracts/**, src/Domains/Source/Services/**, src/Domains/Source/Dialects/**, src/Domains/Source/Exceptions/**, src/Domains/Source/Actions/**, src/Domains/Source/Events/*ActionEvent.php, src/Domains/Source/Console/**, tests/Fixtures/Shop/**, tests/Feature/Source/**
criteria: 4, 5, 6, 7, 8, 9, 10

- [x] 3.1 Write the Shop fixture (products, orders, customers with hidden `email`) and tests for criteria 4–10: registry and exceptions, schema filtering and samples, the guard dataset (rejections and accepted look-alikes), hidden identifiers, the runner's row cap and rollback, the weakened-guard write attempt, timeout wrapping, and the MySQL/PostgreSQL statements against a recording connection.
- [x] 3.2 Implement Source, SourceRegistry, the three dialects and UnsupportedDriverException.
- [x] 3.3 Implement ConnectionSchemaReader with the 600-second cache and `dromedary:schema`.
- [x] 3.4 Implement QueryGuard (strip comments and literals, single statement, keyword and function denylist, identifier checks) and QueryRunner with QueryResult.
- [x] 3.5 Implement ListSourcesAction and ShowSourceAction with read event pairs.
- [x] 3.6 Run vendor/bin/pest; all green.

## Group 4: Knowledge
package: Dromedary
depends on: 3
files: src/Domains/Knowledge/Actions/**, src/Domains/Knowledge/Data/**, src/Domains/Knowledge/Events/*ActionEvent.php, src/Domains/Knowledge/Contracts/**, src/Domains/Knowledge/Services/**, tests/Feature/Knowledge/**
criteria: 23, 24

- [x] 4.1 Write tests for CRUD on definitions, verified queries and table notes (guarded SQL, existing table), and for the retriever's budget and ranking and a replaced binding.
- [x] 4.2 Implement the Data objects, actions and event pairs.
- [x] 4.3 Implement the Retriever contract and KeywordRetriever.
- [x] 4.4 Run vendor/bin/pest; all green.

## Group 5: The agent, asking and runs
package: Dromedary
depends on: 3, 4
files: src/Domains/Analysis/**, src/Domains/Conversation/Actions/**, src/Domains/Conversation/Data/**, src/Domains/Conversation/Events/*ActionEvent.php, src/Domains/Conversation/Console/**, src/Dromedary.php, src/Facades/Dromedary.php, tests/Feature/Analysis/**, tests/Feature/Conversation/**, tests/Feature/FakeTest.php
criteria: 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 25, 29, 36

- [x] 5.1 Write tests with the AI SDK fake scripting tool calls: Cortex registration and LockedTools; the four tools and their results (truncation, errors as results, share_rows false, hidden columns); steps stored without rows; instruction contents; chart spec validation; asking and its guards; the job's answered and failed paths (step limit, deadline, provider error); cancel; rate limit; list/show scoping; prune; verify; audit event contracts; Dromedary::ask() and fake().
- [x] 5.2 Settle per-run tool construction against Cortex's agent registry (spec risk "Cortex API fit") and implement AnalystAgent and the four tools.
- [x] 5.3 Implement ChartSpec validation and AnalysisRunner (instructions, limits, cancellation check, step recording, usage).
- [x] 5.4 Implement AskQuestionAction, RunAnalysisJob, CancelAnswerAction, VerifyAnswerAction, the conversation read and delete actions, the rate limiter and `dromedary:prune`.
- [x] 5.5 Implement Dromedary::ask(), sources() and fake() with FakeAnalyst.
- [x] 5.6 Run vendor/bin/pest; all green.

## Group 6: Charts and dashboards
package: Dromedary
depends on: 5
files: src/Domains/Dashboard/Actions/**, src/Domains/Dashboard/Data/**, src/Domains/Dashboard/Events/*ActionEvent.php, src/Domains/Dashboard/Services/**, tests/Feature/Dashboard/**
criteria: 26, 27

- [x] 6.1 Write tests: chart data re-run and cached, a chart whose SQL now fails the guard, dashboard CRUD, pin and unpin with the source rule, pinned charts surviving prune.
- [x] 6.2 Implement ChartData, the dashboard actions, PinChartAction and UnpinChartAction.
- [x] 6.3 Run vendor/bin/pest; all green.

## Group 7: HTTP API and MCP
package: Dromedary
depends on: 4, 5, 6
files: src/Domains/*/routes.php, src/Domains/*/Http/**, src/Domains/*/Resources/**, src/Domains/*/Mcp/**, src/Mcp/DromedaryServer.php, tests/Feature/Http/**, tests/Feature/Mcp/**, tests/Feature/SurfacesTest.php
criteria: 30, 31, 32

- [x] 7.1 Write wiring tests per route and tool (status, validation, authorization, payload), SurfacesTest with the route-name list, the parity and output-schema tests, the Passport guard test and the MCP transport defaults.
- [x] 7.2 Implement resources with schema(), requests with persist(), controllers and per-domain routes.
- [x] 7.3 Implement MCP requests and tools and register them on DromedaryServer.
- [x] 7.4 Run vendor/bin/pest; all green.

## Group 8: OpenAPI and TypeScript client
package: Dromedary
depends on: 7
files: openapi.json, client/**, workbench/app/Providers/WorkbenchServiceProvider.php, tests/Feature/OpenApiTest.php
criteria: 33

- [x] 8.1 Write OpenApiTest (fresh export equals openapi.json; stamp matches).
- [x] 8.2 Configure Scramble in the workbench provider, add `@response` types to controllers, run `composer client:generate`, commit openapi.json and client/.
- [x] 8.3 Run vendor/bin/pest; all green.

## Group 9: Atrium module
package: Dromedary
depends on: 8
files: atrium/**, dist/atrium/**, composer.json (extra.atrium), tests/Feature/AtriumModuleTest.php
criteria: 34, 35

- [x] 9.1 Write AtriumModuleTest and the Vitest suites (conversation screen states and polling, steps, chart rendering with a stubbed vega-embed, verify/pin/cancel, knowledge screens, dashboards, integration manifest, nuxt-ui-guard).
- [x] 9.2 Scaffold atrium/ on Keen's module (package.json, vite config, SDK pin), write integration.json, routes, pages and components.
- [x] 9.3 `pnpm typecheck && pnpm test && pnpm build`; declare extra.atrium; commit atrium/ and dist/atrium/ together.
- [x] 9.4 Run vendor/bin/pest; all green.

## Group 10: README, Boost skill and changelog
package: Dromedary
depends on: 7
files: README.md, CHANGELOG.md, resources/boost/skills/dromedary-development/SKILL.md, tests/Feature/DocsTest.php
criteria: 37

- [x] 10.1 Write DocsTest (every route name and config key the README mentions exists; the read-only-user section is present).
- [x] 10.2 Write README.md, the Boost skill and CHANGELOG.md.
- [x] 10.3 Run vendor/bin/pest; all green.
