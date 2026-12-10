# Decisions

(D-001 to D-008 are in shape.md. D-009 to D-014 were open there. The user delegated them on 2026-12-09 with "just speed through everything yourself", so each proposal was adopted without a spec-review round. Any of them can be reopened before the factory runs.)

## D-009: How does a run execute?
- Choice: One queued job per answer (`RunAnalysisJob` on `dromedary.queue`), with a step limit and a deadline. Clients poll `show-answer`. No server-sent events and no Impex in v1.
- Rationale: proposal adopted. Keeps the requires at Keystone and Cortex; polling works identically over HTTP and MCP, which parity needs. Live steps are still visible because each step is stored as it happens.
- Date: 2026-12-09
- Raised by: shaping

## D-010: Which SQL dialects does v1 support?
- Choice: MySQL/MariaDB, PostgreSQL and SQLite, each a `Dialect` adapter that knows how to open a read-only transaction, set the statement timeout and quote identifiers. A source on any other driver is rejected when it is resolved.
- Rationale: proposal adopted. SQLite carries the tests; the other two are what suite apps run.
- Date: 2026-12-09
- Raised by: shaping

## D-011: How are verified queries matched to a question?
- Choice: Keyword overlap in v1 (`KeywordRetriever`), behind a `Retriever` contract bound in the container.
- Rationale: proposal adopted. No vector store is required to install the package; an embedding-backed retriever is a follow-up spec.
- Date: 2026-12-09
- Raised by: shaping

## D-012: What is the chart format?
- Choice: Vega-Lite specs. `render-chart` accepts a spec whose `mark` is one of `bar`, `line`, `area`, `point`, `arc`, `rect`, `text`; the data comes from the chart's SQL, never inline in the spec, and `data.url`, `datasets` and expression-bearing `transform`/`params` are rejected. The Atrium module renders with `vega-embed`.
- Rationale: proposal adopted. Smaller bundle than Plotly, and a declarative spec is easy to validate and store.
- Date: 2026-12-09
- Raised by: shaping

## D-013: May rows be sent to the model provider?
- Choice: A per-source `share_rows` flag, default `true`. When `false`, `describe-table` returns no sample rows, and `run-sql` returns the columns, the row count and rows only for queries whose every selected column is an aggregate; otherwise it returns the count and a note. The stored step and the chart still hold the real result for the user.
- Rationale: proposal adopted. Lets a host point Dromedary at a sensitive database without shipping its rows to a provider.
- Date: 2026-12-09
- Raised by: shaping

## D-014: Per-user limits?
- Choice: A rate limit on asking (`dromedary.limits.asks_per_minute`, default 10, per user). Token usage is recorded per answer and not capped.
- Rationale: proposal adopted.
- Date: 2026-12-09
- Raised by: shaping

## D-015: Approval
- Choice: Spec approved without a `/ring-master-spec-review` run.
- Rationale: the user asked for every stage to be run through without stopping. No critic has read this spec; run `/ring-master-spec-review` first if you want the scope, risk and testability passes Spotlight had.
- Date: 2026-12-09
- Raised by: user
