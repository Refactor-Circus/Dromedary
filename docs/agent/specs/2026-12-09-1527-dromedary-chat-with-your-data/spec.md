# Dromedary: chat-with-your-data analyst package

> **Superseded in part** by `2026-12-09-1955-dromedary-elasticsearch-sources`: `sql` is now `query`, `dialect` is `language`, `run-sql` is `run-query`, and sources are read through engines.

Ticket: [T-002](../../tickets/T-002.md)

## Goal

Let a signed-in user of a suite app ask a question in plain English about a database the host has allowed, and get back a written analysis and a chart, produced by a Cortex agent that explores the schema and runs read-only SQL until it has an answer. What the agent learns about the business is stored and reused, and any chart can be pinned to a dashboard that refreshes itself.

## Acceptance criteria

Each criterion is proved by a Pest test run by `vendor/bin/pest` unless it says otherwise. Decisions D-001 to D-008 are in `shape.md`, D-009 to D-015 in `decisions.md`.

**Package**

1. `refactor-circus/dromedary` exists at `Dromedary/` (`RefactorCircus\Dromedary`) and is registered with Keystone as package `dromedary`. It requires PHP `^8.5`, `laravel/framework ^13.35`, `laravel/passport ^13.12`, `laravel/ai ^1.2`, `laravel/mcp ^1.0.1`, `refactor-circus/keystone ^2.1` and `refactor-circus/cortex ^2.1`, and nothing else from the suite. `require-dev`, scripts, VCS repositories and `local:install`/`local:update` match Keen's. A `ComposerTest` asserts this, and that no `refactor-circus/atrium` or `refactor-circus/impex` appears anywhere in `composer.json`. `composer test` passes: PHPStan level 7, Pint, 100% type coverage, Pest.
2. `config/dromedary.php` has a banner per section and these keys, in this order: `sources`, `limits` (`timeout_ms` 15000, `max_rows` 5000, `model_rows` 50, `model_bytes` 16384, `max_steps` 15, `deadline_seconds` 180, `asks_per_minute` 10, `knowledge_bytes` 8192), `queue` (`connection`, `name`, `sync` false), `dashboards` (`ttl` 300), `retention_days` (null), `tables`, then the suite sections `routes`, `mcp{web,local}`, `authorization{enabled}`, `abilities`, `policies`, `cortex`. `sources` is `[]` on a fresh install. A `ConfigPatternTest` checks the shape with Keystone's `ConfigShape`, and the defaults.
3. `tests/ArchTest.php` runs the `php`, `security` and `refactorCircus` presets and Keystone's `Arch` checks (Data inputs, action event pairs, writes in transactions, model event gaps, literal table names, models without policies, requests owning `persist()`), and asserts `RefactorCircus\Dromedary` uses no `RefactorCircus\Atrium`, `RefactorCircus\Keen` or `Dedoc\Scramble`.

**Sources**

4. A source is an entry of `dromedary.sources`: `key => [connection, label, driver-independent options: only (tables), except (tables), hidden_columns, share_rows (default true), notes]`. `Dromedary::sources()->all()` returns `Source` value objects; `find('missing')` throws `SourceException::forKey()`. No table stores sources and no action, route or tool creates, changes or deletes one.
5. A source whose connection driver is not `mysql`, `mariadb`, `pgsql` or `sqlite` throws `UnsupportedDriverException` when resolved, never at boot (D-010).
6. `SchemaReader::tables(Source)` returns only tables allowed by `only`/`except`, never a `dromedary.tables` table (D-008), and never a column in `hidden_columns`. `describe(Source, table)` returns columns, types, nullability, primary and foreign keys, and up to three sample rows, with none when `share_rows` is false (D-013). Asking for a table the source does not expose throws a validation error keyed `table`. The schema is cached per source for 600 seconds and `dromedary:schema {source} --refresh` clears it.

**Read-only execution**

7. `QueryGuard` accepts a statement only when, after stripping comments and string literals, it is a single statement beginning with `SELECT` or `WITH`. A dataset test rejects at least: `INSERT`, `UPDATE`, `DELETE`, `DROP`, `ALTER`, `TRUNCATE`, `CREATE`, `GRANT`, `CALL`, `SET`, `PRAGMA`, `ATTACH`, `COPY`, stacked statements (`SELECT 1; DROP …`), a data-modifying CTE (`WITH x AS (DELETE … RETURNING *) SELECT …`), `SELECT … INTO OUTFILE`/`INTO DUMPFILE`/`INTO` a table, `FOR UPDATE`/`FOR SHARE`/`LOCK IN SHARE MODE`, and `LOAD_FILE`, `pg_read_file`, `pg_sleep`, `SLEEP`, `BENCHMARK`, `dblink`, `lo_import`. Each rejection throws `QueryRejectedException` naming the reason. The same dataset proves that keywords inside string literals or quoted identifiers (`SELECT 'drop table'`) are accepted.
8. `QueryGuard` rejects a statement that names a table outside the source's allowed tables or a hidden column, by identifier match after normalising quotes and case, and rejects `SELECT *` on a table that has hidden columns.
9. `QueryRunner::run(Source, sql)` is the only class in `src/` that executes SQL on a source connection (arch test: no other class calls `DB::connection()` with a source's connection name, and tools hold no connection). It runs the guard, then executes inside the dialect's read-only transaction with the statement timeout, reads at most `max_rows` rows through a cursor (the statement runs as written, so its own `ORDER BY` holds) and marks the result truncated when more exist, and always rolls back. `ConnectionSchemaReader` reads structure through Laravel's schema builder and executes no statement of the model's. It returns a `QueryResult` (columns, rows, `rowCount`, `truncated`, `durationMs`).
10. Against a real SQLite source in tests, a statement that passes a deliberately weakened guard and tries to write still changes nothing, proving the transaction is read-only on its own. A statement the database refuses fails with a wrapped `DromedaryException` (`QueryFailedException`) that keeps the driver exception as `previous`. SQLite has no statement timeout and no read-only transactions, so its dialect sets `PRAGMA query_only` and the timeout applies to MySQL, MariaDB and PostgreSQL only. The MySQL and PostgreSQL dialects are proved by asserting the exact statements they issue (`SET SESSION TRANSACTION READ ONLY` / `START TRANSACTION READ ONLY` and `MAX_EXECUTION_TIME`; `BEGIN TRANSACTION READ ONLY` and `SET LOCAL statement_timeout`) against a recording connection.

**The agent**

11. `AnalystAgent` extends Cortex's `Domains\ConcreteAgent\Support\Agent`, is registered with Cortex as `dromedary-analyst` when `dromedary.cortex.enabled` is true, and carries `#[LockedTools]`. A test asserts Cortex lists it with `tools_overridable: false` and that a published prompt override is the prompt it runs with.
12. Its tools are exactly `list-tables`, `describe-table`, `run-sql` and `render-chart`, each a `Laravel\Ai\Contracts\Tool` constructed for one run (source, answer), so a tool call can only reach that run's source.
13. `run-sql` returns to the model at most `model_rows` rows and `model_bytes` bytes, with the true row count and a `truncated` flag. A rejected or failing statement returns the error message as the tool result and does not throw. With `share_rows` false it follows D-013. Hidden columns never appear in any tool result.
14. Every tool call is stored as a `StepModel` on the answer before the result goes back to the model: kind, tool, input (the SQL), row count, duration, error. The stored step never contains result rows.
15. The instructions given to the agent contain the dialect name and server version, the source's `notes`, the knowledge selected for the question (criterion 24) and the prior messages of the conversation, and tell it to explore before querying and to end with a written analysis. A test with the AI SDK's fake asserts each part is present.
16. `render-chart` validates a Vega-Lite spec per D-012 (allowed marks; no inline `data.values` beyond 0 rows, no `data.url`, no `datasets`, no `params`, no expression strings), requires the SQL that produces its data, runs that SQL through `QueryRunner`, and stores a `ChartModel` linked to the answer. An invalid spec or SQL returns an error to the model.

**Conversations and runs**

17. `AskQuestionAction` takes `AskQuestionData` (`source`, `question` up to 4000 characters, optional `conversation` uuid): one operation both starts and continues a conversation. It creates the conversation when none is given (title from the first 80 characters of the question), stores the user message and an assistant message with status `pending`, and its finished event (dispatched after commit) starts `RunAnalysisJob` on `dromedary.queue` through the Analysis domain's listener. It fails with a validation error keyed `source` for an unknown source or one the user may not query, and keyed `conversation` for a conversation that is not the user's or belongs to another source.
18. `RunAnalysisJob` sets the answer `running`, runs the agent, and stores the final text, token usage and step count with status `answered`. It stops with `failed` and a stored reason when the agent exceeds `max_steps`, the deadline passes, or the provider throws; the exception is reported, never rethrown to the queue for retry (`tries` 1).
19. `CancelAnswerAction` sets a `pending` or `running` answer to `cancelled`; the job checks the status before each step and stops. Cancelling an `answered`, `failed` or `cancelled` answer is a validation error keyed `answer`.
20. Asking is rate-limited per user to `limits.asks_per_minute` on both HTTP (429) and MCP (an error result); the two surfaces count separately.
21. Listing conversations returns only the caller's, cursor-paginated, newest first. Showing one returns its messages with each answer's status, steps (with SQL), charts and usage. Another user's conversation is 404.
22. `dromedary:prune` deletes conversations (with messages, steps and unpinned charts) older than `retention_days`, and does nothing when it is null.

**Knowledge**

23. Definitions (`term`, `slug`, `meaning`, optional `sql`), verified queries (`question`, `sql`) and table notes (`table`, `note`, one per table) each belong to a source key, are addressed by uuid, and have create, update, delete and list actions; definitions and verified queries also a show action. A definition's and verified query's SQL must pass `QueryGuard` for that source when saved. A table note's table must exist in the source's exposed schema.
24. `Retriever::for(Source, question)` returns the source's definitions and table notes up to `limits.knowledge_bytes`, then the verified queries ranked by keyword overlap with the question, most relevant first, within the remaining budget. `KeywordRetriever` is bound to the contract and a host binding replaces it (D-011).
25. `VerifyAnswerAction` turns an `answered` answer into a verified query from its question and the SQL of its last successful `run-sql` step, and marks the answer verified. It is a validation error for an answer with no successful SQL step or one already verified.

**Charts and dashboards**

26. Showing a chart returns its spec and fresh rows, under `result`: its SQL is re-run through `QueryRunner` and cached for `dashboards.ttl` seconds, keyed by chart and source. A chart whose SQL no longer passes the guard returns the spec with an `error` and no data.
27. Dashboards have create, update, delete, list and show actions, and `PinChartAction`/`UnpinChartAction`. A dashboard belongs to one source and accepts only that source's charts. A pinned chart survives the pruning of its conversation.

**Authorization and audit**

28. Every model has a policy registered from `dromedary.policies`. Abilities defined in Keystone from the provider: `dromedary.sources.query`, `dromedary.conversations.view-any` (other users' conversations), `dromedary.knowledge.view`, `dromedary.knowledge.manage`, `dromedary.dashboards.view`, `dromedary.dashboards.manage`; all granted to `admin`; `member` gets `sources.query`, `knowledge.view` and `dashboards.view`. A per-source gate `dromedary.sources.query:{key}` can deny one source. Tests with Keystone's `FakePermissions` cover each, plus guest 401 and member 403.
29. Write actions dispatch a starting and a finished event; read actions' events implement `ReadActionEvent`. Recording a step, settling an answer and storing a chart are internal actions (no route or tool) whose events implement `UnauditedActionEvent`, so Keen logs the question and not each step.

**HTTP and MCP**

30. The JSON API under `dromedary.routes.prefix` (default `dromedary`, middleware `['api', 'auth:api']`) has exactly the routes in the Design table; a `SurfacesTest` holds the list by route name.
31. `DromedaryServer` exposes one MCP tool per route with the same input rules and the same resource payload; Keystone's `Parity` check proves it, every tool declares `outputSchema()`, and `mcpTool()` checks each answer against it. `ask-question-tool` and `show-answer-tool` let an agent ask and poll.
32. Web MCP is on by default behind `auth:api`; local MCP only while `APP_ENV=local`.

**OpenAPI, client and Atrium**

33. `openapi.json` is exported by Scramble (dev only) through the workbench provider; `client/` is `@refactor-circus/dromedary-client` (`createDromedaryClient({ baseUrl })`) with `src/schema.d.ts`, `dist/` and `openapi.sha256` committed. `OpenApiTest` fails, naming `composer client:generate`, when a fresh export differs.
34. `atrium/` builds `@refactor-circus/dromedary-atrium` to `dist/atrium/` (`atrium.js`, `atrium.css`, `integration.json`, `build.json`), declared in `extra.atrium` with key `dromedary`. `AtriumModuleTest` asserts the declaration and that `build.json`'s source hash matches `atrium/` and `client/src`.
35. The module's screens (Vitest in `atrium/test`): conversations list; a conversation with question input, answers showing status, collapsible steps with SQL, the written analysis, charts rendered with `vega-embed`, and "mark correct", "pin to dashboard" and "cancel" controls; knowledge screens for definitions, verified queries and table notes per source; dashboards list and a dashboard of live charts. An unanswered answer polls until it settles. The `nuxt-ui-guard` test passes.

**Public API and docs**

36. `Dromedary::ask($source, $question, $user = null)` runs `AskQuestionAction` and returns the pending answer; `Dromedary::fake()` swaps the agent for a scripted one with `assertAsked()` and `assertNothingAsked()`.
37. `README.md` covers installation, the `SELECT`-only database user and why, sources, limits, the agent and its Cortex prompt, knowledge, dashboards, the API and tool table, and testing. A `DocsTest` checks every route name and config key it mentions exists. `resources/boost/skills/dromedary-development/SKILL.md`, `CHANGELOG.md`, `AGENTS.md` (with `CLAUDE.md` symlinked) and `ring-master.yml` exist on Keen's shape.

## Design

**Domains.**

- `Source`: `Support\Source` (value object), `Services\SourceRegistry`, `Contracts\SchemaReader` + `Services\ConnectionSchemaReader`, `Contracts\Dialect` + `Dialects\{MySql,Postgres,Sqlite}Dialect`, `Services\QueryGuard`, `Services\QueryRunner`, `Support\QueryResult`, read actions `ListSourcesAction`, `ShowSourceAction`, command `dromedary:schema`.
- `Analysis`: `Agents\AnalystAgent`, `Tools\{ListTables,DescribeTable,RunSql,RenderChart}Tool`, `Services\AnalysisRunner` (builds the instructions, runs the agent, records steps), `Jobs\RunAnalysisJob`, `Support\ChartSpec` (validation), `Testing\FakeAnalyst`.
- `Conversation`: `ConversationModel`, `MessageModel`, `StepModel`; `AskQuestionAction`, `CancelAnswerAction`, `VerifyAnswerAction`, list/show/delete conversation actions; enums `MessageRole`, `AnswerStatus`, `StepKind`; command `dromedary:prune`.
- `Knowledge`: `DefinitionModel`, `VerifiedQueryModel`, `TableNoteModel`, their CRUD actions, `Contracts\Retriever`, `Services\KeywordRetriever`.
- `Dashboard`: `ChartModel`, `DashboardModel` (pivot `dashboard_chart` with position), CRUD, pin/unpin, `Services\ChartData` (re-run and cache).

**Tables** (names from `dromedary.tables`): `conversations` (uuid, user morph, source, title), `messages` (uuid, conversation, role, content, status, failure, verified_at, usage json, timestamps), `steps` (message, position, kind, tool, input, row_count, duration_ms, error), `definitions`, `verified_queries` (optional message), `table_notes`, `charts` (uuid, message nullable, source, title, spec json, sql), `dashboards` (uuid, source, name), `dashboard_chart`.

**Routes** (name prefix `dromedary.`; each has a tool named after it):

| Method | URI | Name |
| --- | --- | --- |
| GET | `sources` | `sources.index` |
| GET | `sources/{source}` | `sources.show` |
| GET, POST | `conversations` | `conversations.index`, `conversations.store` (ask; `conversation` continues one) |
| GET, DELETE | `conversations/{conversation}` | `conversations.show`, `conversations.destroy` |
| GET | `answers/{answer}` | `answers.show` |
| POST | `answers/{answer}/cancel` | `answers.cancel` |
| POST | `answers/{answer}/verify` | `answers.verify` |
| GET, POST | `sources/{source}/definitions` | `definitions.index`, `definitions.store` |
| GET, PATCH, DELETE | `definitions/{definition}` | `definitions.show`, `.update`, `.destroy` |
| GET, POST | `sources/{source}/verified-queries` | `verified-queries.index`, `.store` |
| GET, PATCH, DELETE | `verified-queries/{verifiedQuery}` | `verified-queries.show`, `.update`, `.destroy` |
| GET, POST | `sources/{source}/table-notes` | `table-notes.index`, `.store` |
| PATCH, DELETE | `table-notes/{tableNote}` | `table-notes.update`, `.destroy` |
| GET | `charts/{chart}` | `charts.show` |
| GET, POST | `dashboards` | `dashboards.index`, `dashboards.store` |
| GET, PATCH, DELETE | `dashboards/{dashboard}` | `dashboards.show`, `.update`, `.destroy` |
| POST | `dashboards/{dashboard}/charts` | `dashboards.pin` |
| DELETE | `dashboards/{dashboard}/charts/{chart}` | `dashboards.unpin` |

**Flow.** ask → `AskQuestionAction` (transaction: conversation, user message, pending answer) → after commit `RunAnalysisJob` → `AnalysisRunner` resolves the source, retrieves knowledge, builds the agent with tools bound to (source, answer) → each tool call: check cancelled and limits, run, store a step, return the result → final text stored, status `answered` → client polling `answers.show` sees steps appear, then the answer.

**Testing.** Follows `testing/test-layers`. The guard, runner, schema reader and retriever are tested as services against a second in-memory SQLite connection seeded by a `Shop` fixture (products, orders, customers with a hidden `email` column). The agent is faked through the AI SDK so tests script tool calls; no test calls a provider. HTTP, MCP and commands test wiring only.

**Departures from standards.**

- `models/stored-identifiers`: conversations, answers, charts and dashboards are addressed by uuid, not slug, because they have no natural name (as Spotlight did). Logged in `docs/agent/standards-feedback.md`.
- `architecture/dependencies`: requires `laravel/passport` and defaults to `auth:api`, as Keen and Cortex do.
- `models/models`: sources have no model (D-006), and models ship no factories.
- 31 routes, not 32: continuing a conversation is `conversations.store` with a `conversation`, so there is no `conversations.ask`.

## Out of scope

Writes to an analysed database; stored credentials or user-added connections; file and CSV upload; drivers other than the three in D-010; an evaluation harness; embedding-backed retrieval; server-sent events or live streaming; token budgets; scheduled reports and alerts; embedding the chat outside Atrium; dashboards spanning sources.

## Risks and open questions

- **The guard is a tokenizer, not a parser.** It can be wrong in both directions. The read-only transaction (criterion 10) and the host's `SELECT`-only user are what make a miss harmless; the README must say the database user is required, not optional, for any source holding data that matters.
- **Read-only does not mean cheap.** A `SELECT` can still be expensive. The timeout and row cap bound it; pointing a source at a replica is recommended in the README.
- **Data leaves the app.** With `share_rows` true, sample rows and results go to the model provider. The README says so next to the flag.
- **Prompt injection through data.** Text in a row can tell the model to do things. The tools give it nothing to do but read the same source, so the exposure is the same source's data appearing in the answer to a user already allowed to query it; hidden columns are enforced in the guard and reader, never by the prompt.
- **Cortex API fit.** Per-run tool construction (criterion 12) assumes a concrete agent can be built with constructor arguments per run while staying registered by class; if Cortex's registry resolves agents only from the container, `AnalysisRunner` binds the run context in a scoped binding instead. To settle in Group 4.
- **No spec review was run** (D-015).
