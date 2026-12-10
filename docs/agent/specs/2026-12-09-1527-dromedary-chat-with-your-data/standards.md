# Standards for Dromedary

| Standard | File | Source | Why it applies |
| --- | --- | --- | --- |
| actions/actions-events | vendor/refactor-circus/standards/standards/actions/actions-events.md | refactor-circus/standards@dev-main | Ask, cancel, verify, knowledge, chart and dashboard actions with event pairs; read actions without transactions or audit |
| actions/domain-guards | vendor/refactor-circus/standards/standards/actions/domain-guards.md | refactor-circus/standards@dev-main | Unknown source, source the user may not query, answer not cancellable, chart SQL failing the guard, as field-keyed validation errors |
| architecture/configuration | vendor/refactor-circus/standards/standards/architecture/configuration.md | refactor-circus/standards@dev-main | config/dromedary.php: sources (empty), limits, queue, dashboards, retention_days, tables, then the shared sections in suite order |
| architecture/container-bindings | vendor/refactor-circus/standards/standards/architecture/container-bindings.md | refactor-circus/standards@dev-main | SchemaReader, QueryRunner, Dialect and Retriever contracts with adapters; schema memoized in a scoped binding |
| architecture/dependencies | vendor/refactor-circus/standards/standards/architecture/dependencies.md | refactor-circus/standards@dev-main | Requires Keystone and Cortex; no package depends on Dromedary; no Atrium or Keen PHP |
| architecture/domain-modules | vendor/refactor-circus/standards/standards/architecture/domain-modules.md | refactor-circus/standards@dev-main | Domains/Source, Analysis, Conversation, Knowledge and Dashboard, one provider each |
| architecture/naming | vendor/refactor-circus/standards/standards/architecture/naming.md | refactor-circus/standards@dev-main | ConversationModel, AskQuestionAction, QuestionAskedActionEvent, VerifiedQueryModel, AnalystAgent |
| architecture/public-api | vendor/refactor-circus/standards/standards/architecture/public-api.md | refactor-circus/standards@dev-main | Dromedary facade (ask, sources, fake); final classes; Dialect and Retriever as the extension points |
| architecture/service-providers | vendor/refactor-circus/standards/standards/architecture/service-providers.md | refactor-circus/standards@dev-main | Provider wiring, publish tags, commands, Cortex agent registration, rate limiter |
| data/data-objects | vendor/refactor-circus/standards/standards/data/data-objects.md | refactor-circus/standards@dev-main | AskQuestionData, ListConversationsData and one Data per write and list action |
| data/value-objects | vendor/refactor-circus/standards/standards/data/value-objects.md | refactor-circus/standards@dev-main | Source, QueryResult, TableSchema; AnswerStatus, MessageRole, StepKind, ChartMark enums |
| errors/exceptions | vendor/refactor-circus/standards/standards/errors/exceptions.md | refactor-circus/standards@dev-main | DromedaryException base; SourceException, QueryRejectedException, UnsupportedDriverException; wrapped driver errors |
| http/authorization | vendor/refactor-circus/standards/standards/http/authorization.md | refactor-circus/standards@dev-main | A policy per model; per-source query ability; owner-only conversations |
| http/request-persist | vendor/refactor-circus/standards/standards/http/request-persist.md | refactor-circus/standards@dev-main | One request per operation, persist() calling one action |
| http/resources | vendor/refactor-circus/standards/standards/http/resources.md | refactor-circus/standards@dev-main | One resource per payload with schema(), shared by HTTP and MCP |
| http/routes | vendor/refactor-circus/standards/standards/http/routes.md | refactor-circus/standards@dev-main | Per-domain routes.php, explicit names dromedary.{resource}.{operation} |
| models/lifecycle-events | vendor/refactor-circus/standards/standards/models/lifecycle-events.md | refactor-circus/standards@dev-main | Lifecycle events for the eight models |
| models/migrations | vendor/refactor-circus/standards/standards/models/migrations.md | refactor-circus/standards@dev-main | One create migration, table names from dromedary.tables |
| models/models | vendor/refactor-circus/standards/standards/models/models.md | refactor-circus/standards@dev-main | Eight models with getTable(), policies, factories, casts |
| models/stored-identifiers | vendor/refactor-circus/standards/standards/models/stored-identifiers.md | refactor-circus/standards@dev-main | Conversations, answers, charts and dashboards by uuid; knowledge by slug; sources by config key; host users by route key |
| testing/arch-tests | vendor/refactor-circus/standards/standards/testing/arch-tests.md | refactor-circus/standards@dev-main | ArchTest with the php, security and refactorCircus presets plus Keystone's Arch checks |
| testing/test-layers | vendor/refactor-circus/standards/standards/testing/test-layers.md | refactor-circus/standards@dev-main | Behaviour at the actions and services; HTTP, MCP and commands test wiring only |
