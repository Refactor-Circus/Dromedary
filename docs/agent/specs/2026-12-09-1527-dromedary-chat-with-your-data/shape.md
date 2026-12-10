# Dromedary — Shaping Notes

## Scope

Create `refactor-circus/dromedary` (`RefactorCircus\Dromedary`), the suite's chat-with-your-data analyst, modelled on camelAI. A signed-in user asks a question in plain English about a database the host has allowed. An agent explores the schema, runs read-only SQL, reads the results or the error, tries again, and answers with a written analysis and a chart. It is not one-shot text-to-SQL: the loop, and what it has learned about the business, are the product.

In scope:

- **Scaffold.** Scaffolded by `ringside new-package` per `new_packages`, with the Keystone conventions: registered as package `dromedary`, domain modules, `config/dromedary.php`, configurable tables `dromedary.tables`, PHP `^8.5`, requires Keystone, Cortex, `laravel/ai`, `laravel/mcp` and Passport at Cortex's constraints.
- **Sources (domain `Source`).**
  - A source is a Laravel database connection the host lists in `dromedary.sources`: a key, the connection name, a label, an optional table allowlist or denylist, and column names to hide (never described, never returned). Empty by default, so a fresh install can query nothing.
  - Sources are config, not rows: no stored credentials, no model. `list-sources` and `show-source` read the config; `show-source` includes the introspected schema (tables, columns, types, keys, approximate row counts), cached.
  - A `SchemaReader` contract with adapters per driver (Laravel's schema builder underneath), so the agent's tools never touch a vendor API directly.
- **Read-only execution (in `Source`).** One `QueryRunner` service is the only code that sends SQL to a source. Every query:
  - passes a guard that accepts exactly one statement starting with `SELECT` or `WITH`, with no stacked statements, no `INTO OUTFILE`/`COPY`/locking clauses, and no reference to a table or column the source hides;
  - runs inside a database-level read-only transaction with a statement timeout (`dromedary.limits.timeout_ms`), on the source's connection;
  - is wrapped with a row cap (`dromedary.limits.max_rows`), and the result handed to the model is truncated further (`dromedary.limits.model_rows`, plus a byte cap) with the true row count alongside.
  The README states that the host should also give the connection a `SELECT`-only database user: the guard is the second lock, not the first.
- **The agent (domain `Analysis`).**
  - `AnalystAgent`, a Cortex concrete agent (`Domains\ConcreteAgent\Support\Agent`), registered with Cortex as `dromedary-analyst`, marked `#[LockedTools]` because its safety depends on exactly these tools. Its prompt is Cortex-managed: versioned, publishable, overridable without a deploy.
  - Tools, each a `Laravel\Ai\Contracts\Tool` bound to the run's source: `list-tables`, `describe-table` (columns, types, keys, a few sample rows), `run-sql`, `render-chart` (stores a chart spec with the SQL that produced its data). A SQL error is returned to the model verbatim so it can correct itself; it never throws out of the loop.
  - Context given to the agent on every run: the SQL dialect and version, the source's table notes, the matching definitions and verified queries (below), and the conversation so far.
- **Conversations and runs (domain `Conversation`).**
  - `ConversationModel` (owner user, source key, title) and `MessageModel` (role, content, status), plus `StepModel` for each thing the agent did while answering (tool name, SQL, row count, duration, error), so every surface can show the work.
  - Asking is an action (`AskQuestionAction`) that stores the user message and an assistant message in `pending`, then queues the run (`dromedary.queue`). The run has a step limit and a deadline, and can be cancelled. Statuses: `pending`, `running`, `answered`, `failed`, `cancelled`.
  - Token usage and step counts are recorded per answer.
- **Knowledge (domain `Knowledge`).**
  - `DefinitionModel`: a term, its meaning, and optionally the SQL that implements it ("active customer"), per source.
  - `VerifiedQueryModel`: a question and the SQL that answered it correctly, per source. Created by hand or by marking an answer correct (`VerifyAnswerAction`, which copies the answer's final SQL).
  - `TableNoteModel`: free-text notes per table (deprecated, misleading columns, how it joins).
  - Retrieval for a question: all definitions and notes for the source up to a size budget, plus the closest verified queries.
- **Charts and dashboards (domain `Dashboard`).**
  - `ChartModel`: title, chart spec (JSON), the SQL behind it and the source key; created by `render-chart`.
  - `DashboardModel` with pinned charts. Viewing a dashboard re-runs each chart's SQL through `QueryRunner` (same guard and limits), cached for `dromedary.dashboards.ttl`.
- **Surfaces.** JSON API and MCP tools with the same operations and payloads (Keystone request bases, one resource per payload), including `ask-question-tool` and `show-answer-tool` so another agent can ask Dromedary. Committed `openapi.json` and `@refactor-circus/dromedary-client`. Boost skill and README.
- **Atrium module.** Vue in `atrium/`, built to `dist/atrium/` and declared in `extra.atrium`, on the Keen and Cortex pattern: a chat screen per conversation with the steps and SQL collapsible under each answer, charts rendered from their specs, "mark correct" and "pin to dashboard" on an answer, knowledge management screens (definitions, verified queries, table notes), and dashboard screens. Integration manifest in `atrium/src/integration.json`; no Atrium PHP.
- **Authorization.** A policy per model in `dromedary.policies`; abilities through Keystone (`dromedary.sources.query`, `dromedary.conversations.*`, `dromedary.knowledge.*`, `dromedary.dashboards.*`). A conversation is visible to its owner; knowledge and dashboards are shared per source. Querying a source needs the ability for that source.
- **Audit.** Asking, verifying, and knowledge and dashboard changes are ordinary Keystone actions with event pairs, so Keen records them when installed. Each SQL statement the agent runs is a `StepModel` row, not an audit entry.
- **Public API.** A `Dromedary` facade: `Dromedary::ask(string $source, string $question, ?Authenticatable $user = null)`, `Dromedary::sources()`, and `Dromedary::fake()` for host tests.
- **Commands.** `dromedary:schema {source}` (print or refresh the cached schema) and `dromedary:prune` (delete conversations older than `dromedary.retention_days`, default `null`).

Out of scope: any write to an analysed database; stored credentials or user-added connections; CSV/file upload; warehouses without a Laravel database driver; an evaluation harness with known-answer question sets (follow-up spec); embedding the chat elsewhere (camelAI's iframe API); scheduled reports and alerts.

## Decisions

- D-001: the spec lives at the workspace root because Dromedary doesn't exist yet, as with Guardian and Spotlight. The workspace root isn't a git repository, so the spec folder was created by hand in `docs/agent/specs/` and `ringside spec commit` has nothing to commit. (Process note, 2026-12-09.)
- D-002: package name **Dromedary** (user, 2026-12-09).
- D-003: the agent loop runs on **Cortex**, as a concrete agent with registered tools, the way Troupe stands on Cortex (user, 2026-12-09). Dromedary requires Cortex; it does not call the Laravel AI SDK's providers on its own.
- D-004: v1 ships the JSON API, MCP tools, the OpenAPI document with the TypeScript client, and the Atrium module (user, 2026-12-09).
- D-005: read-only is enforced three times: the host's `SELECT`-only database user (documented), a database-level read-only transaction with a timeout, and the statement guard. The model's prompt is never the control.
- D-006: sources are config, not database rows. Dromedary stores no credentials and cannot be pointed at a new database through its API or MCP tools.
- D-007: `AnalystAgent` is `#[LockedTools]`. Cortex still versions its prompt, but a toolset override cannot hand it a tool that writes.
- D-008: Dromedary's own tables (`dromedary_*`) are never a source unless the host lists that connection deliberately, and then the `dromedary_*` tables are hidden by default.
- D-009: open for spec review: how a run executes. Proposed: one queued job per answer with a step limit and deadline, status polled by the client (`show-answer`). Alternatives: server-sent events from the API for live steps; an Impex flow per run, as Troupe does, which adds Impex as a requirement but gives retries, deadlines and cancellation for free.
- D-010: open for spec review: which SQL dialects v1 supports. Proposed: MySQL/MariaDB, PostgreSQL and SQLite (SQLite also carries the tests). The read-only transaction and timeout syntax differ per driver, so each one is an adapter.
- D-011: open for spec review: how verified queries are matched to a new question. Proposed: keyword match in v1 (no vector store required), with a `Retriever` contract so an embedding-backed one can replace it.
- D-012: open for spec review: the chart format and renderer. Proposed: Vega-Lite specs validated against a small allowlist of mark types, rendered in the Atrium module. camelAI uses Plotly; Plotly's bundle is several times larger.
- D-013: open for spec review: whether sample rows from `describe-table` and query results may be sent to the model provider at all for a given source. Proposed: a per-source `share_rows` flag, default true; when false the model sees column names, types and aggregates it asks for, but `describe-table` sends no sample rows.
- D-014: open for spec review: per-user limits (questions per hour, tokens per day). Proposed: a rate limit on asking from config, and token usage recorded but not capped in v1.

## Context

- **Depends on:** Keystone and Cortex at their current releases. Nothing must merge first.
- **Optional siblings:** Keen records Dromedary's actions when installed (no dependency). Atrium v2 loads the module when installed.
- **Followed by (separate specs):** an evaluation harness (`dromedary:eval` over a known-answer question set, run on every prompt version); embedding-backed retrieval; scheduled reports.
- **Product:** no product mission or roadmap files exist beyond `ring-master.md`. Dromedary is a new roadmap item.
- **References:** see `references.md`.
- **Visuals:** none yet. The Atrium screens follow Cortex's run screen and Keen's tables; camelAI's chat (question, live SQL, chart, written analysis) is the model for the conversation screen.

## Standards

- architecture/configuration: `config/dromedary.php` with banners; `sources` empty by default, `limits`, `queue`, `dashboards`, `retention_days`, `tables`, then the shared `routes`, `mcp`, `authorization`, `abilities`, `policies`, `cortex` sections in suite order.
- architecture/container-bindings: `SchemaReader`, `QueryRunner` and `Retriever` contracts with per-driver adapters; scoped where they memoize schema.
- architecture/dependencies: requires Keystone and Cortex; no package depends on Dromedary; Keen and Atrium referenced by nothing in PHP.
- architecture/domain-modules: `Domains/Source`, `Domains/Analysis`, `Domains/Conversation`, `Domains/Knowledge`, `Domains/Dashboard`.
- architecture/naming: `ConversationModel`, `AskQuestionAction`, `QuestionAskedActionEvent`, `VerifiedQueryModel`, …
- architecture/public-api: `Dromedary` facade (`ask`, `sources`, `fake`), final classes, `SchemaReader` adapters and `Retriever` as the documented extension points.
- architecture/service-providers: provider shape, publish tags, commands behind `runningInConsole()`, Cortex agent and tool registration.
- actions/actions-events: ask, cancel, verify, knowledge and dashboard actions with event pairs; read actions without transactions.
- actions/domain-guards: unknown or unlisted source, source the user may not query, run not cancellable, chart SQL failing the guard.
- data/data-objects, data/value-objects: `AskQuestionData`, `ListConversationsData`, …; `AnswerStatus` and `StepKind` enums; a readonly `Source` value object and `QueryResult`.
- errors/exceptions: `DromedaryException` base; `SourceException::forKey()`, `QueryRejectedException`, wrapped driver exceptions with the previous kept.
- http/authorization, http/request-persist, http/resources, http/routes: the API, with the same resources feeding MCP.
- models/models, models/migrations, models/lifecycle-events, models/stored-identifiers: eight models and their tables; host users by route key; conversations and dashboards by slug or uuid.
- testing/arch-tests, testing/test-layers: ArchTest preset; behaviour tested at the actions; the guard and `QueryRunner` tested against real SQLite with write attempts; the agent faked through the AI SDK.
