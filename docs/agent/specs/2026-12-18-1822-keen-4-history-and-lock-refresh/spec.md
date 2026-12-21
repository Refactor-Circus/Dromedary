# Keen 4 history and lock refresh

## Goal
Dromedary runs on Keen 4.0 and serves its history on its own API and MCP server behind per-surface flags, with a refreshed local lock.

## Acceptance criteria
1. `composer.json` requires `refactor-circus/keen` `^4.0`; the refreshed lock installs Keen 4 (replacing the stale 3.0.3) and `laravel/framework` satisfying `^13.46`.
2. `config/dromedary.php` ships `keen.history.routes` / `.mcp`, both `true`, coerced from env.
3. With the routes flag on, `dromedary.history.index` is at `api/dromedary/history` behind the same middleware as Dromedary's other routes; a guest gets 401.
4. With the flags off at boot, no history route is registered and no history tool offered.
5. The server offers `list-dromedary-history-tool` once while the MCP flag is the boolean `true` and Dromedary audits; never otherwise.
6. History authorization is unchanged.
7. Cortex no longer offers the history tool.
8. The test base refuses stray HTTP requests.
9. Docs describe the change; routes, tools and `openapi.json` match what is served.

## Design
- Config `keen.history.{routes,mcp}` after `audit`.
- `DromedaryServiceProvider::boot()`: `loadApiRoutesFrom(fn () => Keen::historyRoutes('dromedary'))`.
- `DromedaryServer::createContext()`: `$this->tools = [...self::TOOLS, ...Keen::historyTools('dromedary')]`.
- Tests: flag cases in HistoryTest, reboot case in PackageTest, Composer/Cortex expectations.

## Out of scope
- Cortex picking up context-only tools.
- Release numbering.
- Pushing or publishing.

## Risks and open questions
- Cortex 3.2 requires `keen ^3.0` and is a runtime dependency; the committed manifest resolves from VCS only once Cortex releases a Keen-4-compatible version.
