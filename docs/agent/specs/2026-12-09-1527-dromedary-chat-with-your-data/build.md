# Build: Dromedary

Built on 2026-12-09 in `Dromedary--2026-12-09-1527-dromedary-chat-with-your-data/` on branch `ring-master/2026-12-09-1527-dromedary-chat-with-your-data`, by hand in one session rather than by the factory workflow. Nothing is committed beyond the scaffold commit `ringside new-package` made on `main`; no reviewer round ran and no PR is open.

## Gate

Run on the Mac with PHP 8.5.13:

- `composer test`: exit 0. PHPStan level 7: no errors. Pint: 427 files pass. Type coverage: 100%. Pest: 285 passed, 1429 assertions.
- `vendor/bin/ringside check`: passed.
- `composer client:generate`: `openapi.json` (31 operations) and `client/` regenerated and stamped; `OpenApiTest` passes.
- `atrium/`: `pnpm typecheck` clean, `pnpm test` 40 passed (4 files), `pnpm build` wrote `dist/atrium/`; `AtriumModuleTest` passes.

## What was built

All ten task groups. 31 API operations, each with an MCP tool; eight models; five domains; the analyst agent with four locked tools; the Atrium module with six screens.

## Not verified

- **No live MySQL, MariaDB or PostgreSQL.** Their dialects are tested by the statements they issue against a recording connection. Only SQLite ran real queries, including the proof that writes fail with the guard weakened.
- **No model provider was called.** Every analysis in the suite is scripted with the AI SDK's fake. The prompt has not been tried against a real model.
- **The Atrium module was not loaded in a running Atrium.** It builds, typechecks and passes its Vitest suite against the SDK's mocks.
- **No spec review and no code review** (D-015).

## Differences from the approved spec

Recorded in `spec.md` (criteria 9, 10, 17, 20, 23, 26, 29 and the route table were edited to match):

- Rows are capped by reading through a cursor, not by wrapping the statement in a subquery, which would have dropped its `ORDER BY` on MySQL.
- SQLite has no statement timeout; its dialect uses `PRAGMA query_only`.
- One ask operation, so 31 routes rather than 32.
- Every record is addressed by uuid, knowledge included.
- A chart's rows are under `result`, because Laravel drops the `data` wrapper from a payload that has a `data` key.
- HTTP and MCP count the ask rate limit separately.
- No model factories, and the renamed-tables check lives in `tests/Feature/PackageTest.php`.

## Things a reviewer should look at

- `src/Domains/Source/Services/QueryGuard.php` and `tests/Feature/Source/QueryGuardTest.php`: the guard and its dataset. It strips `#` to the end of the line as a comment on every database, which is right for MySQL and would cut a PostgreSQL `#>` JSON operator short (the cut statement is what runs, so it is safe, but the query would fail or mislead).
- Hidden columns: the guard cannot see a PostgreSQL whole-row reference (`SELECT c FROM customers c`). The README says to rely on column grants or a view.
- `src/Domains/Analysis/Services/AgentAnalyst.php`: how a run is limited and settled.
- `atrium/src/components/DromedaryChart.vue`: Vega with the expression interpreter and a loader that loads nothing. The Vega bundle is about 1.1 MB (325 kB gzipped), loaded only when a chart is drawn.
