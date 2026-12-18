# Tasks: Keen 4 history and lock refresh

## Group 1: Keen 4 adoption
depends on: none
files: composer.json, config/dromedary.php, src/DromedaryServiceProvider.php, src/Mcp/DromedaryServer.php, tests/TestCase.php, tests/Pest.php, tests/Feature/HistoryTest.php, tests/Feature/PackageTest.php, tests/Feature/ComposerTest.php
criteria: 1, 2, 3, 4, 5, 6, 7, 8

- [x] 1.1 Write tests for the flags, the reboot with flags off, Cortex's tool list, the Keen requirement and the HTTP guard
- [x] 1.2 Require Keen ^4.0, refresh the local lock, add the flags, register the route and tool
- [x] 1.3 Run composer test:unit; all green

## Group 2: Docs
depends on: 1
files: README.md, AGENTS.md, CHANGELOG.md, resources/boost/skills/dromedary-development/SKILL.md
criteria: 9

- [ ] 2.1 Check DocsTest's README assertions (config keys named must exist)
- [ ] 2.2 Update README, AGENTS.md, CHANGELOG.md and the boost skill
- [ ] 2.3 Run composer test:unit; all green
