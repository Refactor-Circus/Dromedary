# Dromedary: saved charts as Atrium widgets, with time ranges

## Why

People want to build dashboards out of whatever they asked for. Dromedary had dashboards of its own, one source each, beside Atrium's, which already has layout, sharing and every other package's widgets.

## Decisions (the user's, 2026-12-10)

- **D-1. Drop Dromedary's dashboards.** Tables, models, actions, routes, tools, abilities and screens go. Atrium's dashboards are the dashboards.
- **D-2. Viewers can change a chart's time range.** Queries take the period as parameters.

## Decisions (the build's)

- **D-3. One widget, the chart id as its setting.** Atrium stores settings per placement, so `dromedary.chart` is declared once and each placement names a saved chart.
- **D-4. Saved is a state of the chart**, not a list it is on: `saved_at`, `saved_by`. A saved chart outlives its conversation.
- **D-5. A saved chart is seen by everyone who may query its source.** A shared dashboard would otherwise show tiles nobody can open. Unsaved, it stays the asker's.
- **D-6. Periods are bound parameters**, `from` and `to`, native to each language (`:from` in SQL, `?from` in ES|QL), `to` exclusive. The runner refuses a query that uses them without a range. Nothing is written into a query string.
- **D-7. The period a viewer picks is not stored.** Viewers of a shared dashboard cannot change it; the chart's default (`range`) is its saver's to set.
- **D-8. A day bound is sent as a day.** `Y-m-d` compares the same against date and timestamp columns on every database; SQLite compares text.

## Acceptance criteria

1. No dashboard remains: no table, model, policy, action, route, tool, ability, config key or screen named for one. The domain is `Chart`.
2. `TimeRange` has the ten named ranges and two-date ranges; `to` is exclusive; an unknown name is a validation error keyed `range`.
3. `Engine::parameters()` reports which of `from`/`to` a checked statement uses, outside strings only. `execute()` binds them. `QueryRunner::run()` refuses a ranged query without a range and binds only what is used.
4. The SQL guard accepts `:from` and `:to` as values. ES|QL parameters go to the client as named params beside the query.
5. `run-query` and `render-chart` take `range`. A chart whose query is ranged stores that range as its default; any other stores null.
6. `GET charts/{chart}` takes `range`, or `from` with `to`, and `fresh`. It answers `window`. A chart without a range ignores them. The cache is per chart and period.
7. `POST` and `DELETE charts/{chart}/save`, `PATCH charts/{chart}` (title, range), `GET charts` (saved, of the sources the caller may query, newest first), each with an MCP tool.
8. Policy: view when the answer is visible, or when saved and the source is queryable; save when the answer is visible and the source queryable; update and unsave for the saver and holders of `dromedary.charts.manage`.
9. Deleting a conversation deletes its unsaved charts and keeps the saved ones. Unsaving a chart whose conversation is gone deletes it.
10. The Atrium module declares the `dromedary.chart` widget and a Saved charts screen, and has no dashboards screens. A chart offers its periods when ranged and a refresh always.
11. "Add to dashboard" saves the chart if needed, offers only dashboards the viewer may change plus a new one, and saves the layout with the widget after what is there, carrying the dashboard's version.
12. The widget shows an empty, no-access, gone or failed state instead of a chart when it has none to show.
13. OpenAPI, client and Atrium build are regenerated. README, AGENTS.md, the Boost skill and the changelog say all this.
14. `composer test`, `ringside check`, and the module's typecheck, tests and build pass.

## Addendum 2026-12-10: the three things left out

15. `POST answers/{answer}/result` (`dromedary.charts.store`, `save-answer-result-tool`) saves the rows of an answer's last successful query as a saved chart whose spec is `{"display": "table"}`, for whoever may see the answer and query its source. A ranged query gets the default period. An answer with no successful query is a validation error.
16. A chart whose spec says `display: table`, or a widget placement whose `display` setting is `table`, shows its rows: one figure for a single cell, a table otherwise, nothing drawn.
17. The module registers a settings editor for `dromedary.chart` when the host's Atrium has `widgetSettings()`, and skips it otherwise. The editor lists the saved charts and hands back `{chart, display?}`, keeping any other setting.
18. The Saved charts screen renames a chart in place.

The editor needs an Atrium change (a module-registered settings editor per widget), built in `Atrium--2026-12-10-0935-widget-settings-components`. The module does not import anything new from the SDK, so it still builds against and loads on Atrium 3.0.0.

## Not built

A control to change a saved chart's default period.

## Not verified

The widget has not been placed on a running Atrium dashboard. ES|QL named parameters have not been sent to a cluster.
