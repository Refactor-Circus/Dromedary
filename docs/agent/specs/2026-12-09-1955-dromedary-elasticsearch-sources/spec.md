# Dromedary: Elasticsearch as a source, through engines

## Why

People want to ask about data that lives in Elasticsearch as well as in a database. The first build assumed SQL everywhere: the runner, the schema reader, the tool names and the stored column were all `sql`.

## Decisions

- **D-1. ES|QL, not Query DSL.** ES|QL returns columns and rows, so answers, charts, dashboards, steps and verified queries need no second path, and it has no command that writes. A row cap is one appended `LIMIT`.
- **D-2. Stretch is the transport, and optional.** `refactor-circus/stretch` (^1.1, which adds `esql()`) is under `suggest` and `require-dev`. Only `StretchSearchClient` names it, bound when the class exists. Without it an Elasticsearch source is refused with the command that installs it.
- **D-3. Elastic Agent Builder is not in the query path.** It would put a second model, Kibana and unfiltered tool output between the analyst and the data, outside `QueryRunner`. An Agent Builder agent can still call Dromedary's MCP `ask-question-tool`; that needs nothing new.
- **D-4. Engines.** A source has a `driver` (`database`, the default, or `elasticsearch`). `Engines` maps a driver to an `Engine`: language, guidance for the analyst, introspection, guard, execution, hidden result columns, sample query, aggregate-only test. `QueryRunner` and `CachedSchemaReader` stay the only callers, so the timeout, the row cap and the hidden-column filter hold for every engine.
- **D-5. The ES|QL guard allows commands by name.** Elasticsearch keeps adding commands, some of which call inference endpoints or other indices; a deny list would go stale.
- **D-6. `sql` becomes `query` everywhere**, and `dialect` becomes `language`: columns, Data, resources, MCP tool inputs, the analyst tool (`run-query`), the TypeScript client and the Atrium module. Nothing is released, so there is no migration and no alias.
- **D-7. Ranked search is ES|QL too.** `search-text` builds `FROM t METADATA _score | WHERE MATCH(...) | SORT _score DESC` and runs it through `QueryRunner`, so there is still one path and no Query DSL. The analyst holds the tool only on a source whose engine can rank.
- **D-8. What ES|QL cannot do is said, not hidden.** Nested fields are left out of the columns and listed as `unqueryable`. A multi-valued cell stays a JSON list, its column is reported, and a chart over one is refused.
- **D-9. `field_security`.** `QSTR` and `KQL` search every field, so they are refused on a source that hides fields unless the source declares that its API key cannot read those fields.

## Acceptance criteria

1. `Source` reads `driver` from config, lower-case, defaulting to `database`. Existing sources behave as before.
2. `Engines::for()` returns `DatabaseEngine` or `ElasticsearchEngine` by driver, refuses an unknown driver by name, and `extend()` registers another.
3. `QueryRunner::run()` calls the engine's guard, then its `execute()`, wraps a failure as `QueryFailedException`, cuts to the row cap and drops result columns the engine says are hidden.
4. An Elasticsearch source must list `only`; each entry is a table whose columns come from `_field_caps`, without metadata fields, `object`/`nested` fields and hidden fields, sorted by name, conflicting types joined with `|`.
5. Hidden fields match by full path, by a parent path, or by pattern, case-insensitively.
6. The ES|QL guard accepts only: `FROM` with listed indices (an entry as written, or one name a listed pattern covers, never an `except` name), optional `METADATA`, then commands from the allowed list; `LOOKUP JOIN` only onto a listed index. It refuses remote clusters, quoted names, date math, exclusions, subqueries, a second statement, unclosed strings or comments, a named hidden field, and `QSTR`/`KQL` on a source that hides fields.
7. The guard returns the query with comments removed, and that is what runs. Nothing inside a string is read as a command, index or field.
8. Execution appends `| LIMIT max+1`, passes `limits.timeout_ms` to the client, reports truncation, and renders a multi-valued cell as a JSON list.
9. Without the Stretch binding, using an Elasticsearch source throws `UnsupportedDriverException` naming `composer require refactor-circus/stretch`.
10. `StretchSearchClient` calls `connection($name)->fieldCaps($index, ['*'])` and `connection($name)->esql($query, [], $timeoutMs)` and nothing else.
11. The analyst's prompt names no language; the briefing carries the engine's guidance (SQL with dialect and version, or an ES|QL primer). `run-query` takes `query`.
12. `share_rows: false` on an Elasticsearch source shows values only for a query whose last `STATS` has no `BY`, computes plain aggregates only, and is followed by nothing that could reintroduce a value.
13. Saved knowledge is checked by the guard of its own source.
14. `SourceResource` carries `driver`, and `language` when one source is shown. `openapi.json`, the client and the Atrium build are regenerated.
15. `composer test` and `ringside check` pass; the Atrium module type-checks, tests and builds.

16. `search-text` exists only for a source whose engine `searches()`; it validates the table and fields against the schema, defaults to the table's text columns, caps the limit at 50, escapes the words, and returns no rows when `share_rows` is false.
17. Fields under a `nested` field are not columns; the nested roots that are not hidden are the table's `unqueryable`, shown by `describe-table` and `SourceResource`.
18. A result reports its multi-valued columns; `run-query` passes that on with the `MV_EXPAND` advice; `render-chart` refuses such a result.
19. The hidden-field check reads commands only, never the index list of `FROM` or the index of a `LOOKUP JOIN`.
20. With `field_security: true`, `QSTR` and `KQL` are accepted; a named hidden field is still refused.

## Not verified

No Elasticsearch cluster was queried: the engine runs against a fake `SearchClient`, and Stretch's `esql()` against stubbed transport.
