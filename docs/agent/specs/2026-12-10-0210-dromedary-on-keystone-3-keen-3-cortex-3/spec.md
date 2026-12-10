# Dromedary: build on Keystone 3, Keen 3 and Cortex 3

## Why

The suite is moving to v3: Keystone keeps only generic helpers, Keen owns audit and serves every package's history, and Cortex pulls every package's MCP server and tools itself. Dromedary was built on the 2.1 line and has not been released, so it moves before its first release rather than after.

## Decisions

- **D-1. Keen is required.** Dromedary marks the analyst's bookkeeping events `UnauditedActionEvent`, which is Keen's in v3, and registers a history rule. Cortex 3 requires Keen anyway.
- **D-2. Cortex stays in `require`.** Unlike the other packages, Dromedary does not only reach agents through Cortex: its analyst is a Cortex concrete agent.
- **D-3. Its own history permission**, as every package keeps one: `dromedary.audit.view` for the whole history, `view` on a record for that record's.
- **D-4. Tests boot Keen**, the suite rule.
- **D-5. Sibling packages are installed as copies in the worktree** (`symlink: false`), as CI installs them, because Scramble documents symlinked checkouts differently.
- **D-6. No UPGRADE.md and no version bump.** Nothing was released on 2.1; the branch alias stays `0.1.x-dev`.

## Acceptance criteria

1. `composer.json` requires `refactor-circus/keystone`, `refactor-circus/keen` and `refactor-circus/cortex`, each `^3.0`, and lists Keen's repository. `ComposerTest` asserts it.
2. The provider calls no `registerCortex()`; `boot()` registers the history rule with `Keen::authorizeHistory('dromedary', ...)`.
3. A guest gets 401 from `dromedary.history.index`; a signed-in user without `dromedary.audit.view` 403; a holder 200; with `dromedary.authorization.enabled` off every signed-in user 200; with `dromedary.audit.enabled` off 404 and no history tool.
4. `DromedaryServer::TOOLS` declares no history tool; Keen's `list-dromedary-history-tool` is offered while Dromedary audits.
5. The eight bookkeeping events implement `RefactorCircus\Keen\Contracts\UnauditedActionEvent`, and the history shows none of them after a question is answered.
6. `dromedary.audit.view` is a declared ability (`abilities.view_audit`), granted to admin by default.
7. `config/dromedary.php` has an `audit` section before `cortex`, with banners describing Keen and Cortex 3; `routes.middleware` and `mcp.web.middleware` are lists of strings.
8. With Cortex 3 booted, every tool of `DromedaryServer::TOOLS` is in Cortex's `ToolRegistry` as `dromedary__{tool}`, tagged `dromedary`, within 64 characters, with Keen's history tool beside them. The analyst is still registered as `dromedary-analyst` with locked tools.
9. Nothing under `src/` or `config/` names what Keystone 3 dropped; `ArchTest` checks.
10. `openapi.json`, the client and the Atrium build are regenerated, with `dromedary.history.index` documented.
11. README, AGENTS.md, the Boost skill and the changelog describe the v3 wiring.
12. `composer test` and `ringside check` pass.

## Risks

- **Nothing here can install from Packagist-style sources yet.** Keystone 3, Keen 3 and Cortex 3 are in review, not released; CI fails to install until they are tagged.
- **Atrium 3.** Atrium 3.0 changes neither its front end nor the module contract (`ATRIUM_SHARED_API` stays `2.0`), so the module's code is unchanged. Its SDK is pinned to the Atrium v3.0.0 commit and the build is regenerated from it. It has not been loaded in a running Atrium.
