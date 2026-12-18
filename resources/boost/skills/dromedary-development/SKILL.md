---
name: dromedary-development
description: >
  Ask questions about configured databases in plain English with refactor-circus/dromedary, a JSON API plus MCP tools on
  Cortex: sources and read-only execution, Dromedary::ask() and Dromedary::fake(), the analyst agent and its prompt,
  definitions, verified queries and table notes, Vega-Lite charts, saved charts and their time ranges, the OpenAPI document and the
  @refactor-circus/dromedary-client TypeScript client, authorization abilities, and the dromedary:schema / dromedary:prune commands.
license: MIT
metadata:
  author: Jay Fletcher
---

# Dromedary

Use this skill when a Laravel application uses `refactor-circus/dromedary`, the chat-with-your-data analyst of the Refactor Circus package suite. Dromedary is a JSON API plus MCP tools with no Blade screens; Atrium 3 is the optional UI, and Dromedary ships its Atrium front-end module (JS only, prebuilt in `dist/atrium/`, declared in `composer.json` `extra.atrium`).

## Sources

- A source is an entry of `dromedary.sources`: `key => ['driver', 'connection', 'label', 'only', 'except', 'hidden_columns', 'share_rows', 'notes']`. Empty by default. Nothing in the API or MCP can add one.
- `driver` is `database` (default) or `elasticsearch`. Elasticsearch sources need `refactor-circus/stretch`, name a Stretch connection, must list their indices under `only`, are queried with ES|QL, and want an API key with only `read` and `view_index_metadata`.
- Database drivers: `mysql`, `mariadb`, `pgsql`, `sqlite`. Give the connection a database user that can only `SELECT`: this is required, the guard and the read-only transaction are the second and third locks.
- `hidden_columns` are `table.column` (database) or full field paths and patterns (elasticsearch). `share_rows: false` keeps rows from the model provider (aggregates only).
- `php artisan dromedary:schema {source} --refresh` shows what a source offers.

## Ask

```php
use RefactorCircus\Dromedary\Facades\Dromedary;

$answer = Dromedary::ask('shop', 'Which product line grew fastest last quarter?', $user);
```

- Answers at once with a pending answer (`MessageModel`, `status` pending). One queued job settles it as `answered`, `failed` or `cancelled`. A queue worker must run; `dromedary.queue.sync` runs it inline.
- JSON: `POST api/dromedary/conversations` (`source`, `question`, optional `conversation`) answers 202; poll `GET api/dromedary/answers/{answer}`.
- MCP: `ask-question-tool`, then `show-answer-tool` until settled.
- Steps (`tool`, `input`, `row_count`, `duration_ms`, `error`) are on the answer. Rows are never stored on a step.

## Never bypass the runner

`RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner` is the only path a query takes to a source: the engine's guard, a read-only run under the timeout, the row cap, hidden columns dropped. Do not query a source's connection directly from new code; add a tool or service that calls `QueryRunner::run($source, $query)`.

## The analyst

- Dromedary runs on Keystone 4, Keen 4 and Cortex 4. Keen records its actions; Dromedary serves Keen's `GET history` (`dromedary.history.index`) and `list-dromedary-history-tool` while `dromedary.keen.history.routes` / `dromedary.keen.history.mcp` are `true` (both on by default); the whole history needs `dromedary.audit.view`. Cortex offers Dromedary's MCP tools, the history tool included, to its agents as `dromedary__{tool}`. `dromedary.audit.enabled` and `dromedary.cortex.enabled` switch each off.
- `AnalystAgent` is a Cortex concrete agent registered as `dromedary-analyst`. Its prompt is overridden in Cortex; its tools are `#[LockedTools]`.
- Limits are under `dromedary.limits` (`max_steps`, `deadline_seconds`, `model_rows`, `model_bytes`, `timeout_ms`, `max_rows`, `asks_per_minute`, `knowledge_bytes`).

## Knowledge and charts

- Definitions, verified queries and table notes per source; a saved query must pass its source's guard. `POST answers/{answer}/verify` turns an answer into a verified query.
- Bind `Domains\Knowledge\Contracts\Retriever` to rank knowledge another way.
- Charts are Vega-Lite specs (mark and encoding only, no data of their own) with the query behind them. `GET charts/{chart}` re-runs the query; `?range=last_30_days` or `?from=&to=` shows a chart whose query uses the `from`/`to` parameters for another period. `POST charts/{chart}/save` keeps a chart without its conversation and shows it to everyone who may query its source; `GET charts` lists the saved ones. Dashboards are Atrium's: the `dromedary.chart` widget draws one saved chart per placement (setting `chart`: the chart id).

## Authorization

Abilities: `dromedary.sources.query`, `dromedary.conversations.view-any`, `dromedary.knowledge.view`, `dromedary.knowledge.manage`, `dromedary.charts.manage`, `dromedary.audit.view`. Deny one source with the Gate ability `dromedary.sources.query:{key}`. Policies are swapped in `dromedary.policies`.

## Testing

```php
$analyst = Dromedary::fake('42 orders.');
Dromedary::ask('shop', 'How many orders?', $user);
$analyst->assertAsked();
```

Script tool calls with the AI SDK: `AnalystAgent::fake([new ToolCall('1', 'run-query', ['query' => 'SELECT 1']), 'Done.'])`.

## After changing the API

Run `composer client:generate` and commit `openapi.json` and `client/`. After changing `atrium/`, run `pnpm build` there and commit `dist/atrium/`.
