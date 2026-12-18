# Keen 4 history and lock refresh — Shaping Notes

## Scope

Adopt Keen 4.0 in Dromedary and refresh the local lock. Keen 4 stops adding a history route and MCP tool to other packages, so Dromedary serves its own (`Keen::historyRoutes('dromedary')` in its API group, `Keen::historyTools('dromedary')` in `DromedaryServer::createContext()`), behind strict `dromedary.keen.history.routes` / `.mcp` flags. Fix tests that expected the injected history and guard the suite against stray HTTP calls. The refreshed lock replaces the stale Keen 3.0.3 lock entry (Dromedary required `^3.1`) with Keen 4.0, and locks `laravel/framework` 13.48.

## Decisions

Decided during build, pending owner review:

- **No backwards compatibility** (owner instruction): require `refactor-circus/keen` `^4.0` only. Dromedary is 0.x, so this lands in the unreleased 0.2 line.
- **Both flags default on**: Dromedary's API and MCP are behind `auth:api`.
- **Route registered from `DromedaryServiceProvider::boot()`** through `loadApiRoutesFrom(closure)`.
- **Boot-time flag tests use the existing `RebootsWithConfig` trait** in PackageTest rather than a new test case; `dromedaryHistoryTool()` moved to tests/Pest.php so PackageTest can use it.
- **Cortex no longer offers the history tool**: Cortex pulls `DromedaryServer::TOOLS` only; the Cortex expectation in HistoryTest is inverted.
- **No `redact()` to replace and no McpHooks use** in Dromedary.
- **Local linking mirrors the Keen 4 and Keystone worktrees**; Keen 4 is inline-aliased `as 3.1.99` in the gitignored `composer.local.json` so Cortex 3.2 (`keen ^3.0`, a runtime dependency of Dromedary) resolves.

## Context

- Keen 4 README / UPGRADE.md "Upgrading to 4.0" (worktree `Keen--2026-12-18-1750-history-is-opt-in-per-package`).
- Sibling adoption in Polycart (`Polycart--2026-12-18-1805-keen-4-history-and-lock-refresh`) for the same pattern.

- No UI surface; no visuals.

## Standards

- architecture/configuration — New `keen.history.*` config keys
- architecture/dependencies — `refactor-circus/keen` `^4.0`
- http/routes — History route in the package API group
- testing/test-layers — Feature, mode and Cortex tests
