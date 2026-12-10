# Standards Feedback

Every time work has to break a standard, add a row. `/ring-master-discover-standards` reads this log, so changes to the shared standards are based on evidence.

| Date | Spec | Standard | Deviation | Why |
| --- | --- | --- | --- | --- |
| 2026-12-09 | 2026-12-09-1527-dromedary-chat-with-your-data | models/stored-identifiers | Conversations, messages, knowledge, charts and dashboards are addressed by uuid, not slug | They have no natural name; a definition keeps a slug for display but its uuid is its address, as a slug is only unique per source |
| 2026-12-09 | 2026-12-09-1527-dromedary-chat-with-your-data | architecture/dependencies | `laravel/passport` is a hard `require` and the API and web MCP default to `auth:api` | The suite decision of 2026-12-04, as in Keen and Cortex |
| 2026-12-09 | 2026-12-09-1527-dromedary-chat-with-your-data | architecture/configuration | `routes.enabled`, `mcp.web.enabled` and `cortex.enabled` default to true | The suite decision of 2026-12-07, as in Keen and Cortex |
| 2026-12-09 | 2026-12-09-1527-dromedary-chat-with-your-data | models/models | Sources have no model, policy or table | D-006: sources are config so the package stores no credentials and cannot be pointed at a new database through its API |
| 2026-12-09 | 2026-12-09-1527-dromedary-chat-with-your-data | models/models | Models ship no factories | Tests create records through actions or `Model::query()->create()`; add factories when a host needs them |
