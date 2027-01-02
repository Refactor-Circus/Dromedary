# Release Notes

## [Unreleased](https://github.com/Refactor-Circus/Dromedary/compare/v0.3.1...HEAD)

### Added

- Keen's audit of Dromedary is behind the `dromedary.keen` feature, on by default: with Pennant the flag decides, without it `dromedary.audit.enabled` (`DROMEDARY_AUDIT_ENABLED`) does, as before.
- Every feature can be turned on and off with a [Laravel Pennant](https://laravel.com/docs/pennant) flag, `dromedary.{feature}`, starting at its config switch. Without Pennant the config switches decide, as before. See "Features" in the README.
- Every action fires a failed event, `...FailedActionEvent`, when it throws. The exception still reaches the caller.
- With Spotlight installed, the events in `dromedary.spotlight.events` are tracked for signed-in users, behind the `dromedary.spotlight` feature (`DROMEDARY_SPOTLIGHT_ENABLED`, on by default).

### Changed

- Requires `refactor-circus/keystone` and `refactor-circus/keen` `^4.1`.
- With Pennant installed, routes are always registered and answer 404 while their flag is off. Rebuild the route cache when upgrading. Without Pennant nothing changes.

## [v0.3.1](https://github.com/Refactor-Circus/Dromedary/compare/v0.3.0...v0.3.1) - 2026-12-30

Released as v0.3.1, a patch release with no change for consumers.

### Changed

- Development tooling: the agent workflow plugin and its shared standards package are no longer dev dependencies (`require-dev`, the Composer repositories and plugins, CI, `.gitignore` and the agent hooks), and `AGENTS.md` points only at the package's own standards in `docs/agent/`.
- The old agent spec records under `docs/agent/specs/` are removed; git history keeps them.

## [v0.3.0](https://github.com/Refactor-Circus/Dromedary/compare/v0.2.0...v0.3.0) - 2026-12-21

Released as v0.3.0.

### Breaking

- Requires `refactor-circus/keystone` `^4.0`, `refactor-circus/keen` `^4.0` and `refactor-circus/cortex` `^4.0` (and `refactor-circus/stretch` `^1.2` in `require-dev`). `main` is aliased as `0.3.x-dev`.
- Keen 4: Dromedary serves its own history: `Keen::historyRoutes('dromedary')` in its API group and `Keen::historyTools('dromedary')` in `DromedaryServer::createContext()`, behind the new strict `dromedary.keen.history.routes` / `dromedary.keen.history.mcp` flags (both on by default; add the `keen` section to a published `config/dromedary.php`, then re-run `route:cache`). Cortex 4 reads the tools that context serves, so it offers `dromedary__list-dromedary-history-tool` while the flag is on. On the host, drop `routes`, `mcp` and `except` from a published `config/keen.php` (Keen's "Upgrading to 4.0").

### Changed

- The test suite refuses stray HTTP requests (`Http::preventStrayRequests()`).

## [v0.2.0](https://github.com/Refactor-Circus/Dromedary/compare/v0.1.1...v0.2.0) - 2026-12-18

### Changed

- Dromedary no longer loads its migration from the package: the service provider only publishes it (`dromedary-migrations`, or `dromedary`). New installs run `php artisan vendor:publish --tag="dromedary-migrations"` before `php artisan migrate`.
- Requires `refactor-circus/keen` `^3.1`, up from `^3.0`: Keen 3.1 no longer loads its migrations from the package, so the install steps publish them with `keen-migrations`.
- `main` is aliased as `0.2.x-dev`.

### Upgrading

- If your database already ran Dromedary's migration from the package, **do not** run `vendor:publish --tag=dromedary-migrations`: it re-dates the file, and `migrate` would then try to create tables that exist. Copy the file under its original name instead, so the `migrations` table already lists it: `cp vendor/refactor-circus/dromedary/database/migrations/*.php database/migrations/`.
- Keen 3.1 likewise no longer runs its migrations from the package. If they already ran from it, copy them by name rather than publishing them: `cp vendor/refactor-circus/keen/database/migrations/*.php database/migrations/` (see Keen's "Upgrading to v3.1.0").

## [v0.1.1](https://github.com/Refactor-Circus/Dromedary/compare/v0.1.0...v0.1.1) - 2026-12-10

### Changed

- Require `laravel/mcp` `^1.3`, up from its earlier minimum: past both fixed advisories (the OAuth redirect, fixed in 1.0.1, and the client redirect SSRF, fixed in 1.2.1).

### Fixed

- Composer no longer ignores `PKSA-88pq-9bwm-q4nh`, `PKSA-4hy6-m98j-dz9f`, `PKSA-8qx3-n5y5-vvnd`: Packagist has corrected those advisories' version ranges, so the ignore entries are no longer needed.

## [v0.1.0](https://github.com/Refactor-Circus/Dromedary/commits/v0.1.0) - 2026-12-10

Initial pre-release.

- Sources from `dromedary.sources`: Laravel database connections on MySQL, MariaDB, PostgreSQL or SQLite, with table allow and deny lists, hidden columns and a `share_rows` switch.
- Elasticsearch sources (`driver: elasticsearch`), read with ES|QL through the optional `refactor-circus/stretch`: listed indices as tables, hidden fields, an ES|QL guard that allows commands by name, a row cap and a server-side timeout. The analyst gets a `search-text` tool there, for rows ranked by relevance; multi-valued columns are reported with how to expand them; nested fields are listed as unqueryable.
- Engines: each source driver is read through an `Engine`; `Engines::extend()` registers one of your own.
- Read-only execution: a statement guard, then a read-only transaction with a statement timeout that is always rolled back, and a row cap.
- Built on Keystone 3, Keen 3 and Cortex 3. Keen records Dromedary's actions and serves its history (`dromedary.history.index`, `list-dromedary-history-tool`) to holders of `dromedary.audit.view`; Cortex offers Dromedary's MCP tools to its agents as `dromedary__{tool}`. The Atrium module is built with the Atrium 3.0 SDK.
- The analyst, a Cortex concrete agent (`dromedary-analyst`) with four locked tools: `list-tables`, `describe-table`, `run-query`, `render-chart`.
- Conversations, questions and answers, each answer with its stored steps; one queued job per answer, with a step limit, a deadline and cancellation.
- Knowledge per source: definitions, verified queries and table notes, retrieved by keyword behind a `Retriever` contract.
- Vega-Lite charts stored with their query. A chart about a period takes it as parameters, so anyone looking at it can pick another. Saved charts outlive their conversation and are placed on Atrium dashboards by the `dromedary.chart` widget; Dromedary keeps no dashboards of its own. An answer's result can be saved without a drawing and shown as a table or one figure, and the widget's chart is chosen in Atrium's dashboard editor where Atrium supports it.
- A JSON API of 31 operations with an MCP tool for each, `openapi.json`, `@refactor-circus/dromedary-client`, and an Atrium front-end module.
- `Dromedary::ask()`, `Dromedary::sources()` and `Dromedary::fake()`; `dromedary:schema` and `dromedary:prune`.
