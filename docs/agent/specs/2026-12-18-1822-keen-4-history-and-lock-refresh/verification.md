# Verification: Keen 4 history and lock refresh

Date: 2026-12-18 · Result: PASS

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: `composer | pass | tests/Feature/ComposerTest.php "it requires what the spec names and nothing else"; composer.local.lock: keen 4.0.0, keystone 3.0.4, laravel/framework v13.48.0 |
| Criterion 2: `config/dromedary | pass | tests/Feature/PackageTest.php "it ships safe defaults", "it follows the suite config pattern" |
| Criterion 3: With the routes flag on, `dromedary | pass | tests/Feature/PackageTest.php "it registers its history route in its own API group, and none with dromedary.keen.history.routes off"; tests/Feature/HistoryTest.php "it decides who reads its history, refusing a guest" |
| Criterion 4: With the flags off at boot, no history route is registered and no hist | pass | tests/Feature/PackageTest.php (same test, after `rebootWith`) |
| Criterion 5: The server offers `list-dromedary-history-tool` once while the MCP fla | pass | tests/Feature/HistoryTest.php "it declares no history tool of its own, and gets Keen's while it audits", "it offers the history tool only while dromedary.keen.history.mcp is the boolean true" (false, 'true', 1, null), "it adds the history tool once however often the context is built", "it serves no history and offers no history tool with auditing off" |
| Criterion 6: History authorization is unchanged | pass | tests/Feature/HistoryTest.php "it serves the whole history only with dromedary.audit.view", "it lets every signed-in user read the history while authorization is off" |
| Criterion 7: Cortex no longer offers the history tool | pass | tests/Feature/HistoryTest.php "it is pulled by cortex, each tool under the package's name" |
| Criterion 8: The test base refuses stray HTTP requests | pass | tests/TestCase.php setUp `Http::preventStrayRequests()` |
| Criterion 9: Docs describe the change; routes, tools and `openapi | pass | tests/Feature/DocsTest.php, SurfacesTest.php, OpenApiTest.php (green); README, AGENTS.md, CHANGELOG.md, boost skill |
| Tasks | pass | all boxes ticked |
| Full gate | pass | `composer test` exit 0 (PHPStan, Pint, type coverage 100%, 402 tests) |
| Standards drift | pass | `vendor/bin/ringside check` exit 0 |

## Notes
- Local install only: the committed manifest needs a Cortex release that accepts `keen ^4`.
