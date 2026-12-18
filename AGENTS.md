# Dromedary

This repository is a Laravel package. Keep the package focused, idiomatic, and easy for Laravel developers to install, test, and maintain.

## Package Conventions

- Use Laravel-native package APIs and the existing service provider shape before adding abstractions.
- Keep package names, namespaces, Composer metadata, publish tags, documentation, and examples aligned with `refactor-circus/dromedary`.
- Add only the files and dependencies needed for the package behavior being implemented.
- Prefer explicit Laravel package code over helper abstractions unless the extension point is real.
- Keep tests focused on observable package behavior through public APIs, service provider wiring, commands, routes, published resources, and documentation promises.

## Role in the suite

- Dromedary is the suite's chat-with-your-data analyst, served as a JSON API plus MCP tools, with no Blade screens, views or translations. It requires Keystone 4, Keen 4 and Cortex 4 and nothing else from the suite (Stretch is optional, for Elasticsearch sources, and only `StretchSearchClient` names it); no package depends on it. It ships its Atrium front-end module (JS only).
- Domains: `Source` (the configured sources, their schema, their engines, the only path a query takes to them), `Knowledge` (definitions, verified queries, table notes, the retriever), `Analysis` (the analyst agent, its tools, the job), `Conversation` (conversations, messages, steps), `Chart` (charts, saved charts, time ranges).
- **Read-only is the package's promise.** `Domains\Source\Services\QueryRunner` is the only code that sends a query to a source. It asks the source's `Engine` (picked by the source's `driver` in `Services\Engines`) to check the query, then to run it under the timeout and the row cap, then drops hidden result columns itself. `DatabaseEngine`: `QueryGuard`, then the dialect's read-only transaction, always rolled back. `ElasticsearchEngine`: `EsqlGuard` (commands allowed by name, indices from the source's `only`), then ES|QL through the two-method `SearchClient`. Never query a source's connection anywhere else, and never hand anything a wider Elasticsearch client. `search-text` exists only where `Engine::searches()` is true and builds a query for the runner; it is not a second path. A new kind of source is a new `Engine`, registered with `Engines::extend()`. The guard executes what it analysed (comments removed) and refuses what databases read differently (backslashes in quotes, dollar quoting). `tests/Feature/Source/QueryGuardTest.php` is its dataset, and `EsqlGuardTest.php` is the ES|QL guard's: add a case for anything you make it accept or refuse. `QueryRunnerTest` proves writes fail with the guard weakened.
- **v3 wiring.** The provider calls neither `registerCortex()` nor `loadHistoryRoutes()` and the server declares no history tool: Cortex 4 pulls the server and the tools its context serves, the history tool included (agents see `dromedary__{tool}`), and Dromedary serves Keen 4's history itself: the provider calls `Keen::historyRoutes('dromedary')` inside `loadApiRoutesFrom()` and `DromedaryServer::createContext()` adds `Keen::historyTools('dromedary')`, each behind its strict `dromedary.keen.history.*` flag (never through Keystone's `McpHooks`). The provider also registers who may read the history (`Keen::authorizeHistory('dromedary', ...)`: `dromedary.audit.view` for all of it, `view` for one record). `UnauditedActionEvent` is Keen's. `tests/ArchTest.php` refuses the names Keystone 3 dropped. Tests boot Keen.
- Sources are config (`dromedary.sources`), never rows: there is no source model and no action, route or tool that creates one.
- The analyst is a Cortex concrete agent (`dromedary-analyst`) with `#[LockedTools]`. Its tools extend `Analysis\Tools\AnalystTool`: each is built for one `RunState`, asks `begin()` before working (cancelled, step limit, deadline), and records a step through `RecordStepAction` before the model sees the result. Errors go back to the model as text. Steps never hold rows.
- An answer is settled only through `SettleAnswerAction`, which never changes a settled answer. `AgentAnalyst` never throws: a failure is stored on the answer and reported.
- `RecordStepAction`, `SettleAnswerAction`, `StoreChartAction` and `DeleteUnsavedChartsAction` are internal (no route or tool); `parityGaps()` in `tests/Pest.php` names them. Their events are `UnauditedActionEvent`s.
- Actions extend Keystone's `Action`, take `final readonly` Data, dispatch a starting and a finished event, and write inside `DB::transaction()`. Requests extend `Http\Requests\Request` / `Mcp\Requests\Request` (Keystone's, plus `holds()`, `mayQuery()`, `sourceNamed()`). Records are addressed by uuid (`Support\Concerns\HasPublicUuid`), sources by config key.
- Nested resources are resolved to arrays (`->resolve($request)`), so MCP structured answers match their output schema. `ChartResource` puts rows under `result`, never `data` (Laravel drops the wrapper for a payload that has a `data` key).
- Charts: `Chart\Support\ChartSpec` allows marks and encodings only. There are no dashboards here: a chart is saved (`saved_at`, kept without its conversation, seen by everyone who may query its source) and placed on an Atrium dashboard by the `dromedary.chart` widget, whose setting is the chart id. A query's period is the parameters `from` and `to` (`Source\Support\TimeRange`): engines report which a statement uses (`Engine::parameters()`) and bind them in `execute()`; never write a date into a query string. The Atrium module draws with Vega's expression interpreter and a loader that loads nothing.
- Tables are named through `Support\Tables`; `tests/Feature/PackageTest.php` reruns against renamed tables.
- The provider never loads the migration (no `loadMigrationsFrom()`); it only publishes it under `dromedary` and `dromedary-migrations`. `tests/TestCase.php` loads Dromedary's, Keen's and Cortex's migrations itself, and `testbench.yaml` lists their folders for the workbench.
- OpenAPI and the client: `composer client:generate` after changing a route, rule or resource. Atrium module: `cd atrium && pnpm install && pnpm typecheck && pnpm test && pnpm build`, and commit `dist/atrium/` with it.
- Not verified against a live MySQL, MariaDB or PostgreSQL server, an Elasticsearch cluster, or a real model provider: Elasticsearch runs against `tests/Fixtures/Catalog/FakeSearchClient`, the dialect tests assert the statements issued, and every analysis in the suite is scripted.

## Quick Commands

- Full validation: `composer test`
- Formatting check: `composer lint:check`
- Static analysis: `composer analyse`
- Pest tests: `composer test:unit`
- Workbench build: `composer build`
- Workbench server: `composer serve`
- OpenAPI document and TypeScript client: `composer client:generate`
- Atrium module: `cd atrium && pnpm install && pnpm typecheck && pnpm test && pnpm build`

## Local Skills

- `package-scaffold`: use when adding package capabilities or wiring them through the service provider, including commands, migrations, routes, config, views, translations, assets, middleware, publish tags, workbench files, and console-only behavior.
- `package-testing`: use when adding or changing package tests with Pest 4/5 and Orchestra Testbench.
- `package-release`: use when preparing changelog, release notes, tags, or GitHub release workflow changes.
- `package-compatibility`: use when reviewing code, dependencies, or CI against the PHP and Laravel support matrix.
- `package-generate-skill`: use when updating the bundled Boost skill from the package implementation, README, and examples.

<!-- ring-master:start -->
## Ring Master

- Specs, product docs and local standards live in `docs/agent/`. Shared standards come from `vendor/` through `docs/agent/standards.index.yml`; read the matching standards before changing code.
- Workflow: `/ring-master-shape-spec` → `/ring-master-write-spec` → `/ring-master-create-tasks` → `/ring-master-implement` → `/ring-master-verify-spec`.
- Done means `composer test` passes. When work must break a standard, add a row to `docs/agent/standards-feedback.md`.
- Keep this checkout on `main`: other packages' jobs build against it. Never switch branches, commit or stash here; do any change that is not a factory job (which makes its own) in a worktree beside the package: `git worktree add ../<Package>--<slug> -b <branch> origin/main`, removed once it is merged.
<!-- ring-master:end -->
