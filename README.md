# Dromedary

Chat with your data, for Laravel. A signed-in user asks a question in plain English about a database or a set of Elasticsearch indices you have allowed, and an analyst agent explores the schema, runs read-only queries (SQL, or ES|QL on Elasticsearch), reads the result or the error, tries again, and answers with a written analysis and a chart. It is modelled on [camelAI](https://camelai.com): the loop is the product, not one-shot text-to-SQL.

Dromedary is a JSON API and an [MCP](https://laravel.com/docs/mcp) server mirroring the same operations, with no Blade screens. It stands on two packages of the Refactor Circus suite:

- [Keystone](https://github.com/Refactor-Circus/Keystone) 3: the shared runtime.
- [Keen](https://github.com/Refactor-Circus/Keen) 4: the suite's audit log. It records what people do in Dromedary, and Dromedary serves that history through it.
- [Cortex](https://github.com/Refactor-Circus/Cortex) 3: the analyst is a Cortex concrete agent, so its prompt is versioned and editable without a deploy.

The API is described by a committed [OpenAPI document](#openapi-and-typescript-client) and a typed TypeScript client. [Atrium 3](#a-ui-with-atrium-3) is the optional UI, and Dromedary ships its Atrium front-end module.

> **Status: 0.1, unreleased.** Built and tested against SQLite. The MySQL, MariaDB and PostgreSQL dialects are covered by tests of the statements they issue, not by a live server: try them against a replica before trusting them. Elasticsearch sources are tested against a fake client, not a cluster: try them against yours with a read-only API key. No model provider has been called from the test suite; every analysis there is scripted.

## Installation

```bash
composer require refactor-circus/dromedary
php artisan vendor:publish --tag="dromedary-migrations"
php artisan vendor:publish --tag="keen-migrations"
php artisan vendor:publish --tag="cortex-migrations"
php artisan vendor:publish --tag="dromedary-config"
php artisan migrate
```

Dromedary does not load its migration from the package: publish it, as above, and `migrate` runs the copy in your `database/migrations`. Keen's migrations and Cortex's must be published and run too (`refactor-circus/keen` and `refactor-circus/cortex` are installed with Dromedary; neither loads its migrations from the package); skip any you have already published. The [Laravel AI SDK](https://laravel.com/docs/ai-sdk) needs a provider configured in `config/ai.php`. The JSON API and the web MCP route authenticate with [Laravel Passport](https://laravel.com/docs/passport) by default (`auth:api`), as the rest of the suite does.

Each answer is one queued job, so a queue worker must be running (`dromedary.queue` picks the connection and queue).

### Upgrading from 0.1

Dromedary 0.1 ran its migration from the package. If you migrated with 0.1, **do not** run `vendor:publish --tag="dromedary-migrations"`: it gives the file a new date, and `migrate` would try to create tables you already have. Copy it under its original name instead, so your `migrations` table already lists it:

```bash
cp vendor/refactor-circus/dromedary/database/migrations/*.php database/migrations/
```

Dromedary 0.2 requires Keen 4, which (since 3.1) no longer runs its migrations from the package either. If Keen's migrations ran from the package, copy them the same way rather than publishing them (Keen's "Upgrading to v3.1.0" note):

```bash
cp vendor/refactor-circus/keen/database/migrations/*.php database/migrations/
```

## Read-only: give the connection a SELECT-only user

**This is required, not optional, for any source holding data that matters.** Dromedary sends queries a language model wrote to your database. (Elasticsearch sources have their own three locks, [below](#elasticsearch-sources).) It protects you three times, and the first is yours to set up:

1. **The database user.** Give each source's connection a user that can only `SELECT`, ideally on a replica. This is the lock that cannot be argued with.
2. **A read-only transaction.** Every statement runs in a transaction opened read-only with a statement timeout (`limits.timeout_ms`), and is always rolled back. On SQLite, which has no read-only transactions or statement timeout, `PRAGMA query_only` is set instead.
3. **The statement guard.** A statement is refused unless it is a single `SELECT` (or `WITH ... SELECT`) that names nothing the source hides. It also refuses locking clauses, functions that read files, wait or change settings, system catalogs, backslashes inside quotes and dollar-quoted strings.

The guard is a tokenizer, not a parser, and errs towards refusing. It can still be wrong, which is why it is the third lock and not the first. Read-only also does not mean cheap: a `SELECT` can be expensive. The timeout and the row cap (`limits.max_rows`) bound it; a replica keeps it off your primary.

## Sources

A source is a Laravel database connection, or a set of Elasticsearch indices, that you list in `dromedary.sources`. It is empty by default, so a fresh install can query nothing. Dromedary stores no credentials, and nothing in its API or MCP tools can add a source.

```php
'sources' => [
    'shop' => [
        'connection' => 'shop_readonly',     // a connection in config/database.php
        'label' => 'Shop',
        'only' => [],                          // only these tables, or
        'except' => ['password_resets'],       // every table but these
        'hidden_columns' => ['customers.email'],
        'share_rows' => true,
        'notes' => 'Order totals are in cents.',
    ],
],
```

- The connection's driver must be `mysql`, `mariadb`, `pgsql` or `sqlite`. Any other is refused when the source is first used.
- `hidden_columns` are never described to the model, and a query that names one (with its table) is refused, as is `SELECT *` on a table that has one. A result column of that name is dropped as well. The guard cannot see through every construct (a whole-row reference in PostgreSQL, for one), so **the reliable way to hide a column is not to grant `SELECT` on it**, or to point the source at a view.
- `share_rows` decides whether sample rows and query results are sent to the model provider. With `false`, the model sees column names and types, and values only from queries that select nothing but aggregates (`COUNT`, `SUM`, `AVG`, `MIN`, `MAX`). The person asking always sees the rows.
- Dromedary's own tables are never offered, whatever a source lists.

`php artisan dromedary:schema shop` prints what a source offers; `--refresh` reads it again (the schema is cached for ten minutes).

### Elasticsearch sources

Set `driver` to `elasticsearch` and the source is read with [ES|QL](https://www.elastic.co/docs/reference/query-languages/esql) through [Stretch](https://github.com/Refactor-Circus/Stretch), which is optional and installed separately: `composer require refactor-circus/stretch`. ES|QL returns rows and columns, so answers, charts, dashboards and verified queries work as they do for a database, and it has no command that writes.

```php
'catalog' => [
    'driver' => 'elasticsearch',
    'connection' => 'readonly',              // a connection in config/stretch.php
    'label' => 'Catalog',
    'only' => ['products', 'orders-*'],      // required
    'hidden_columns' => ['customer.email', 'internal.*'],
    'field_security' => false,               // true when the API key cannot read the hidden fields
    'share_rows' => true,
],
```

- `only` is required. Each entry is an index, an alias, a data stream or a pattern, and is one table to the analyst; its columns are its mapped fields. A query may read an entry as it is written, or a single index that a listed pattern covers (`orders-2026` under `orders-*`), and nothing else. `except` takes names a pattern would otherwise cover.
- `hidden_columns` are field names with their full path, or patterns, and apply to every index of the source. Hiding `customer.email` hides `customer.email.keyword` too.
- The three locks, the first of them yours:
  1. **The API key.** Give the Stretch connection a key with only the `read` and `view_index_metadata` privileges on these indices. To hide a field reliably, use field-level security on that key.
  2. **A narrow client.** The engine can reach two calls, `_field_caps` and `_query`. Stretch's own client, which can write, is held by one class and handed to nothing.
  3. **The ES|QL guard.** A query must start with `FROM` and the listed indices, and may use `WHERE`, `EVAL`, `STATS`, `INLINE STATS`, `SORT`, `LIMIT`, `KEEP`, `DROP`, `RENAME`, `DISSECT`, `GROK`, `MV_EXPAND`, `SAMPLE`, `CHANGE_POINT` and `LOOKUP JOIN` (onto a listed index). Everything else is refused, which covers remote clusters, subqueries, `ENRICH`, and the commands that call an inference endpoint (`COMPLETION`, `RERANK`). A query that names a hidden field is refused. `QSTR` and `KQL` search every field, so on a source that hides fields they are refused too, unless `field_security` is `true`: set it when the API key's field-level security already keeps the hidden fields from being read, and the two functions are allowed.
- The row cap is a `LIMIT` appended to every query, and the timeout cancels the query on the cluster. Elasticsearch itself returns at most 10,000 rows by default, whatever `limits.max_rows` says.
- **Ranked search.** On an Elasticsearch source the analyst gets a fifth tool, `search-text`: the rows of one table that best match some words, best first, each with its `_score`. It builds an ES|QL query (`FROM table METADATA _score | WHERE MATCH(...) | SORT _score DESC`) and sends it through the same guard, row cap and hidden-field filter as every other read. It searches the table's text fields unless told which. Scoring in ES|QL needs Elasticsearch 8.18 or 9.0 and later.
- **Fields with several values.** A cell holds one value, so a field with several comes back as a JSON list. The analyst is told which columns those are and to give each value its own row with `MV_EXPAND`, and a chart over such a column is refused with that advice.
- **Nested fields.** ES|QL returns nothing for a `nested` field or anything under it, so they are not offered as columns. They are listed as `unqueryable` on the table, and the analyst is told to say so when a question needs one. To make such data askable, index it flat as well (an `object` field, or a separate index).

**Data leaves your application.** With `share_rows` on, sample rows and the first rows of each result go to the model provider configured in the AI SDK.

## Asking

```php
use RefactorCircus\Dromedary\Facades\Dromedary;

$answer = Dromedary::ask('shop', 'Which product line grew fastest last quarter?');   // as the signed-in user
$answer = Dromedary::ask('shop', 'And the slowest?', $user, $answer->conversation->uuid);
```

`ask()` answers at once with the pending answer (a `MessageModel`). The analysis runs on the queue and settles the answer as `answered`, `failed` or `cancelled`. Each tool call is stored as a step of the answer (the query, the row count, the duration, the error; never the rows), so every surface can show how the answer was reached.

Limits, all under `dromedary.limits`:

| Key | Default | What it bounds |
| --- | --- | --- |
| `timeout_ms` | 15000 | Each statement |
| `max_rows` | 5000 | Rows read from a statement (answers, charts) |
| `model_rows` | 50 | Rows of a result handed to the model |
| `model_bytes` | 16384 | Bytes of a result handed to the model |
| `max_steps` | 15 | Tool calls of one answer |
| `deadline_seconds` | 180 | How long one answer may run |
| `asks_per_minute` | 10 | Questions per person, on the API and on MCP |
| `knowledge_bytes` | 8192 | Knowledge added to the analyst's instructions |

An answer that uses all its steps or runs past its deadline fails with that reason. A failed analysis is never retried by the queue: a retry would spend the provider's tokens on the same question.

## The analyst and its prompt

The analyst is `RefactorCircus\Dromedary\Domains\Analysis\Agents\AnalystAgent`, registered with Cortex as `dromedary-analyst`. Publish a prompt override in Cortex and the next answer runs with it; remove it and the code prompt is back. What a run knows (the query language and its rules, the source's notes, the knowledge picked for the question) is appended to whichever prompt is in force.

Its tools are `list-tables`, `describe-table`, `run-query` and `render-chart`, plus `search-text` on an Elasticsearch source, and they are locked (`#[LockedTools]`): a Cortex toolset override cannot hand the analyst a tool that writes. Each tool is built for one run, so a call can only reach that run's source. A refused or failed statement goes back to the model as text, so it can correct itself.

Set `dromedary.cortex.enabled` to `false` to keep the analyst out of Cortex; it then runs with the prompt it declares. The same switch keeps Dromedary's MCP tools away from Cortex's other agents.

## Knowledge

What makes answers right for your business, per source:

- **Definitions**: a term, what it means here, and optionally the query fragment that implements it ("Active customer").
- **Verified queries**: a question with the query known to answer it. Marking an answer correct (`dromedary.answers.verify`) saves its question and its last successful query as one.
- **Table notes**: free text about a table: what it holds, what misleads, how it joins. One per table.

A saved query must pass the guard of its source, in that source's language (SQL, or ES|QL). For each question, every definition and note of the source is given to the analyst while they fit `limits.knowledge_bytes`, then the verified queries that share the most words with the question. To rank them another way (embeddings, say), bind your own `RefactorCircus\Dromedary\Domains\Knowledge\Contracts\Retriever`.

## Charts, saved charts and dashboards

A chart is a [Vega-Lite](https://vega.github.io/vega-lite/) spec and the query that produces its data. The spec may hold a mark (`bar`, `line`, `area`, `point`, `arc`, `rect`, `text`) and an encoding, or layers of them, and nothing that carries data, loads, links or computes (`data`, `datasets`, `params`, `transform`, `href`, `url`): the arithmetic belongs in the query.

Showing a chart (`dromedary.charts.show`) re-runs its query through the same guard and read-only path, cached per chart and period for `dromedary.charts.ttl` seconds; `fresh=1` runs it now. A chart whose query no longer runs answers with its spec and the reason.

**Time ranges.** The analyst is told to write a question about a period with parameters instead of dates: `:from` and `:to` in SQL, `?from` and `?to` in ES|QL, with `to` exclusive. Such a chart has a default period (`range`), and whoever looks at it can ask for another: `?range=` with one of `today`, `yesterday`, `last_7_days`, `last_30_days`, `last_90_days`, `last_12_months`, `this_month`, `last_month`, `this_year`, `all_time`, or `?from=` and `?to=` with two days. The values are bound by the database driver, or sent as ES|QL parameters beside the query, and are never written into it. A chart whose query has no parameters has `range: null` and always shows the same rows.

**Saved charts.** A chart belongs to its answer and goes when the conversation does, unless it is saved (`dromedary.charts.save`). A saved chart is listed (`dromedary.charts.index`), outlives its conversation, and is seen by everyone who may query its source, so it can sit on a shared dashboard. Whoever saved it, and holders of `dromedary.charts.manage`, can rename it, change its default period and stop keeping it.

**Results without a drawing.** An answer that needed no chart, such as a count, can be saved too (`dromedary.charts.store`): the rows of its last successful query are kept as a saved chart whose spec is `{"display": "table"}`. It is shown as a table, and as one figure when it is a single value.

**Dashboards are Atrium's.** Dromedary has no dashboards of its own. Its Atrium module declares one widget, `dromedary.chart`, whose only setting is a chart id: each placement of it draws one saved chart, live, with the period control for whoever is looking. People build dashboards in Atrium out of whatever they asked for, beside every other package's widgets, and share them with Atrium's sharing. Without Atrium, the saved charts and the two chart endpoints are what you build a dashboard from.

## API

Routes are under `dromedary.routes.prefix` (default `api/dromedary`) and named `dromedary.*`. Each has an MCP tool that answers with the same payload. The history route and tool are Keen's, which Dromedary serves, [below](#audit-and-history).

| Method | URI | Route | Tool |
| --- | --- | --- | --- |
| GET | `sources` | `dromedary.sources.index` | `list-sources-tool` |
| GET | `sources/{source}` | `dromedary.sources.show` | `show-source-tool` |
| GET | `conversations` | `dromedary.conversations.index` | `list-conversations-tool` |
| POST | `conversations` | `dromedary.conversations.store` | `ask-question-tool` |
| GET | `conversations/{conversation}` | `dromedary.conversations.show` | `show-conversation-tool` |
| DELETE | `conversations/{conversation}` | `dromedary.conversations.destroy` | `delete-conversation-tool` |
| GET | `answers/{answer}` | `dromedary.answers.show` | `show-answer-tool` |
| POST | `answers/{answer}/cancel` | `dromedary.answers.cancel` | `cancel-answer-tool` |
| POST | `answers/{answer}/verify` | `dromedary.answers.verify` | `verify-answer-tool` |
| GET | `sources/{source}/definitions` | `dromedary.definitions.index` | `list-definitions-tool` |
| POST | `sources/{source}/definitions` | `dromedary.definitions.store` | `create-definition-tool` |
| GET | `definitions/{definition}` | `dromedary.definitions.show` | `show-definition-tool` |
| PATCH | `definitions/{definition}` | `dromedary.definitions.update` | `update-definition-tool` |
| DELETE | `definitions/{definition}` | `dromedary.definitions.destroy` | `delete-definition-tool` |
| GET | `sources/{source}/verified-queries` | `dromedary.verified-queries.index` | `list-verified-queries-tool` |
| POST | `sources/{source}/verified-queries` | `dromedary.verified-queries.store` | `create-verified-query-tool` |
| GET | `verified-queries/{verifiedQuery}` | `dromedary.verified-queries.show` | `show-verified-query-tool` |
| PATCH | `verified-queries/{verifiedQuery}` | `dromedary.verified-queries.update` | `update-verified-query-tool` |
| DELETE | `verified-queries/{verifiedQuery}` | `dromedary.verified-queries.destroy` | `delete-verified-query-tool` |
| GET | `sources/{source}/table-notes` | `dromedary.table-notes.index` | `list-table-notes-tool` |
| POST | `sources/{source}/table-notes` | `dromedary.table-notes.store` | `create-table-note-tool` |
| PATCH | `table-notes/{tableNote}` | `dromedary.table-notes.update` | `update-table-note-tool` |
| DELETE | `table-notes/{tableNote}` | `dromedary.table-notes.destroy` | `delete-table-note-tool` |
| GET | `charts` | `dromedary.charts.index` | `list-charts-tool` |
| POST | `answers/{answer}/result` | `dromedary.charts.store` | `save-answer-result-tool` |
| GET | `charts/{chart}` | `dromedary.charts.show` | `show-chart-tool` |
| PATCH | `charts/{chart}` | `dromedary.charts.update` | `update-chart-tool` |
| POST | `charts/{chart}/save` | `dromedary.charts.save` | `save-chart-tool` |
| DELETE | `charts/{chart}/save` | `dromedary.charts.unsave` | `unsave-chart-tool` |

`POST conversations` takes `source`, `question` and an optional `conversation` to continue, and answers `202` with the pending answer. Poll `GET answers/{answer}` until `status` is `answered`, `failed` or `cancelled`. Records are addressed by uuid, sources by their config key. Lists are cursor paginated: pass `meta.next_cursor` back as `cursor`.

The MCP server is served over HTTP at `mcp/dromedary` (on by default, behind `auth:api`) and over stdio as `php artisan mcp:start dromedary` while `APP_ENV` is `local`. Cortex pulls the server and its tools itself and offers them to its agents, each tool as `dromedary__{tool}` (`dromedary__ask-question-tool`); `dromedary.cortex.tools` limits which.

## Authorization

With `dromedary.authorization.enabled` on (the default), the API and the tools act as the signed-in user and check the policies in `dromedary.policies`. They ask these abilities of the role store (Guardian), or of the Gate without one:

| Ability | Lets a person | Granted to |
| --- | --- | --- |
| `dromedary.sources.query` | Ask questions about the configured sources | admin, member |
| `dromedary.conversations.view-any` | Read and delete other people's conversations | admin |
| `dromedary.knowledge.view` | Read definitions, verified queries and table notes | admin, member |
| `dromedary.knowledge.manage` | Change knowledge, and mark answers correct | admin |
| `dromedary.charts.manage` | Rename, re-range and stop keeping charts other people saved | admin |
| `dromedary.audit.view` | Read Dromedary's whole history in the audit log | admin |

People read and delete their own conversations. A chart is seen by whoever may see its answer, and once it is saved by everyone who may query its source. The asker saves it; whoever saved it can change it and stop keeping it. To deny one source to someone who holds `dromedary.sources.query`, define the Gate ability `dromedary.sources.query:{key}`; it is asked when it exists. Rename an ability in `dromedary.abilities`, swap a policy in `dromedary.policies`.

## Audit and history

Asking, cancelling, verifying, every knowledge change, and saving, changing and unsaving a chart are Keystone actions with event pairs, and [Keen](https://github.com/Refactor-Circus/Keen) records them. The analyst's own bookkeeping (each step, each settled answer, each stored chart) is not audited: the steps are kept on the answer instead.

Dromedary serves that history through Keen: the provider registers Keen's route with `Keen::historyRoutes('dromedary')` in Dromedary's API group, and the MCP server adds Keen's tool with `Keen::historyTools('dromedary')`. Each surface has a flag, on by default and read strictly (only the boolean `true` serves): `dromedary.keen.history.routes` (`DROMEDARY_KEEN_HISTORY_ROUTES`; re-run `route:cache` after changing it) and `dromedary.keen.history.mcp` (`DROMEDARY_KEEN_HISTORY_MCP`). Cortex pulls only the declared tools, so the history tool stays on Dromedary's own server.

| Method | URI | Route | Tool |
| --- | --- | --- | --- |
| GET | `history` | `dromedary.history.index` | `list-dromedary-history-tool` |

Guests are refused. The whole history needs `dromedary.audit.view`; one record's history (`subject_type` and `subject_id`) needs `view` on that record. With `dromedary.authorization.enabled` off, every signed-in user may read it. Set `dromedary.audit.enabled` to `false` and Keen records nothing of Dromedary's, the route answers 404 and the tool is not offered.

## OpenAPI and TypeScript client

`openapi.json` at the repository root describes the JSON API, and `client/` is `@refactor-circus/dromedary-client`, generated from it:

```ts
import { createDromedaryClient, isSettled } from '@refactor-circus/dromedary-client'

const dromedary = createDromedaryClient({ baseUrl: 'https://app.test/api/dromedary' })

const { data } = await dromedary.POST('/conversations', { body: { source: 'shop', question: 'How many orders last week?' } })
```

After changing a route, a request rule, a Data `rules()` or a resource, run `composer client:generate` (needs Node) and commit the result. `composer test` fails, without Node, when the committed document is stale.

## A UI with Atrium 3

Dromedary's PHP ships no screens. Its Atrium module (JavaScript only, built from `atrium/` to `dist/atrium/` and declared in `composer.json` under `extra.atrium`) gives Atrium three navigation items and a dashboard widget:

- **Ask**: the question box and your conversations. A conversation shows each answer as it is worked out, the steps behind it with their queries, its charts, and buttons to cancel it, mark it correct, save a chart or the result itself, and add either to a dashboard.
- **Saved charts**: every saved chart you may see, drawn over the rows its query returns now, with the same buttons and a pencil to rename it.
- **The `dromedary.chart` widget**: one saved chart on an Atrium dashboard. "Add to dashboard" saves the chart, then adds the widget to a dashboard you may change, or to a new one, after what is already there. A chart with a time range has a period control and every chart a refresh button; the period a viewer picks is theirs and is not stored. The widget can also show a chart as its rows (a table, or one figure for a single value), which is how a saved result is always shown.
- **The widget's settings.** On an Atrium that lets a module give a widget its own settings editor (`widgetSettings`, added after Atrium 3.0.0), adding the widget from Atrium's picker opens a list of the saved charts to choose from, and its settings button reopens it. On Atrium 3.0.0 that editor is not offered: the widget starts empty there, and "Add to dashboard" is the way to place a chart.
- **Knowledge**: definitions, verified queries and table notes per source.

Charts are drawn with Vega's expression interpreter and a loader that loads nothing, so a spec is never evaluated as JavaScript and can show only its own query's rows. To change the module: `cd atrium && pnpm install && pnpm typecheck && pnpm test && pnpm build`, then commit `atrium/` and `dist/atrium/` together.

## Commands

- `php artisan dromedary:schema {source} [--refresh]`: what a source offers the analyst.
- `php artisan dromedary:prune`: delete conversations older than `dromedary.retention_days` (null, the default, keeps them forever). Saved charts are kept. Schedule it.

## Features

Each of these can be turned on and off. With [Laravel Pennant](https://laravel.com/docs/pennant) installed the flag decides, for everyone or for one user, and the config switch is only its starting value: once Pennant has stored a flag, change the flag and not the config. Without Pennant the config switch decides.

| Flag | Config switch in `config/dromedary.php` | Default | What it covers |
|---|---|---|---|
| `dromedary.api` | `routes.enabled` | on | The JSON API |
| `dromedary.mcp` | `mcp.web.enabled` | on | The web MCP server |
| `dromedary.history.api` | `keen.history.routes` | on | The route that lists this package's history, served through Keen |
| `dromedary.history.mcp` | `keen.history.mcp` | on | The history tool on the MCP server |
| `dromedary.cortex` | `cortex.enabled` | on | Offering the MCP server and its tools to agents, with Cortex installed. One value for everyone |
| `dromedary.keen` | `audit.enabled` | on | Keen recording this package's changes, and serving their history. One value for everyone |
| `dromedary.spotlight` | `spotlight.enabled` | on | Tracking this package's events with Spotlight, when it is installed |

`Feature::for(null)->activate('dromedary.api')` sets a flag for everyone, and `Feature::for($user)->activate(...)` for one user. Pennant's own `database` store keeps what it has already given each user, so there also call `Feature::activateForEveryone('dromedary.api')`. With Pennant every route is registered and answers 404 while its flag is off. A flag says whether a feature exists; permissions still decide who may use it.

## Failed actions and analytics

Every action that fires an event when it starts and when it finishes also fires one when it fails: `...FailedActionEvent`, named after the starting event. It carries the exception first, then what the starting event carried, and the exception still reaches the caller. Failed events fire at once, not after a commit, since the action's own work was rolled back.

```php
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskingFailedActionEvent;

Event::listen(function (QuestionAskingFailedActionEvent $event): void {
    report_to_ops($event->exception);
});
```

An exception often cannot be serialized, so in a queued listener copy what you need from it first. Listen for every failure in the suite with `RefactorCircus\Keystone\Contracts\ActionFailedEvent`.

With `keen.failures` on, [Keen](https://github.com/Refactor-Circus/Keen) records failed actions in the audit log too, without the message or the input.

With [Spotlight](https://github.com/Refactor-Circus/Spotlight) installed, the events named in `dromedary.spotlight.events` are tracked for signed-in users. Set `DROMEDARY_SPOTLIGHT_ENABLED=false`, or turn off the `dromedary.spotlight` flag, to stop. Dromedary does not require Spotlight.

## Testing

In your application's tests, answer every question with scripted text and run no agent:

```php
$analyst = Dromedary::fake('42 orders.');

Dromedary::ask('shop', 'How many orders?', $user);

$analyst->assertAsked(fn (string $question, string $source) => $source === 'shop');
```

To script the analyst's tool calls instead, fake the agent with the AI SDK: `AnalystAgent::fake([new ToolCall('1', 'run-query', ['query' => 'SELECT 1']), 'Done.'])`. Set `dromedary.queue.sync` to `true` to run the analysis inside the asking request.

The package's own suite: `composer test` (PHPStan, Pint, 100% type coverage, Pest).

## Not built yet

An evaluation harness (question sets with known answers, run on every prompt version), embedding-backed retrieval, live streaming of an answer, token budgets, scheduled reports, and a control to change a saved chart's default period (the API and the MCP tool do it).

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
