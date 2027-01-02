<?php

declare(strict_types=1);

use RefactorCircus\Dromedary\Domains\Chart\Events\AnswerResultSavedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartSavedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUnsavedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Events\ChartUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Policies\ChartPolicy;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerCancelledActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\AnswerVerifiedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\ConversationDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Events\QuestionAskedActionEvent;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\MessageModel;
use RefactorCircus\Dromedary\Domains\Conversation\Models\StepModel;
use RefactorCircus\Dromedary\Domains\Conversation\Policies\ConversationPolicy;
use RefactorCircus\Dromedary\Domains\Conversation\Policies\MessagePolicy;
use RefactorCircus\Dromedary\Domains\Conversation\Policies\StepPolicy;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionCreatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\DefinitionUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteCreatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\TableNoteUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryCreatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryDeletedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Policies\DefinitionPolicy;
use RefactorCircus\Dromedary\Domains\Knowledge\Policies\TableNotePolicy;
use RefactorCircus\Dromedary\Domains\Knowledge\Policies\VerifiedQueryPolicy;

return [

    /*
    |--------------------------------------------------------------------------
    | Sources
    |--------------------------------------------------------------------------
    |
    | What people may ask questions about: databases, and Elasticsearch indices.
    | Empty by default: a fresh install can query nothing. Dromedary stores no
    | credentials and nothing in its API or MCP tools can add a source; each
    | one is a connection you name here.
    |
    |     'shop' => [
    |         'connection' => 'shop_readonly',
    |         'label' => 'Shop',
    |         'only' => [],                         // only these tables, or
    |         'except' => ['password_resets'],      // every table but these
    |         'hidden_columns' => ['customers.email'],
    |         'share_rows' => true,
    |         'notes' => 'Orders are in cents.',
    |     ],
    |
    |     'catalog' => [
    |         'driver' => 'elasticsearch',
    |         'connection' => 'readonly',           // a Stretch connection
    |         'only' => ['products', 'orders-*'],   // required
    |         'hidden_columns' => ['customer.email', 'internal.*'],
    |         'field_security' => false,
    |     ],
    |
    | driver:         `database` (the default) or `elasticsearch`. Elasticsearch
    |                 sources need refactor-circus/stretch and are queried with
    |                 ES|QL.
    | connection:     database: the connection name in config/database.php;
    |                 its driver must be mysql, mariadb, pgsql or sqlite.
    |                 elasticsearch: the connection name in config/stretch.php.
    | only / except:  database: table names. elasticsearch: `only` is required
    |                 and lists the indices, aliases, data streams or patterns
    |                 the source offers; each entry is one table. A query may
    |                 read an entry as written, or one index a pattern covers.
    | hidden_columns: database: `table.column` names. elasticsearch: field
    |                 names with their full path, or patterns, across every
    |                 index of the source; a hidden field hides the fields
    |                 under it. Never described to the model and never
    |                 returned; a query that names one is rejected.
    | field_security: elasticsearch only. True says the API key cannot read the
    |                 hidden fields either (field-level security), which
    |                 makes QSTR and KQL, which search every field, safe to
    |                 allow. Leave false unless the key really is restricted.
    | share_rows:     Whether sample rows and query results may be sent to the
    |                 model provider. False sends column names, types and
    |                 aggregates only. Rows are always shown to the person.
    |
    | SECURITY: the credentials are the lock that cannot be argued with.
    | Give each database connection a user that can only SELECT, ideally on a
    | replica. Give each Elasticsearch connection an API key with only the
    | `read` and `view_index_metadata` privileges on the indices it offers,
    | and hide fields with field-level security on that key. Dromedary also
    | runs every SQL query in a read-only transaction and rejects anything but
    | a single SELECT, and accepts ES|QL only when it reads the listed indices
    | with commands from a fixed list.
    |
    */

    'sources' => [],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | timeout_ms:       Statement timeout of every query.
    | max_rows:         Rows a query may return to a person (charts, steps).
    | model_rows:       Rows of a result handed to the model.
    | model_bytes:      Bytes of a result handed to the model.
    | max_steps:        Tool calls one answer may make.
    | deadline_seconds: How long one answer may run.
    | asks_per_minute:  Questions one person may ask per minute.
    | knowledge_bytes:  Budget for definitions, notes and verified queries in
    |                   the agent's instructions.
    |
    */

    'limits' => [
        'timeout_ms' => 15000,
        'max_rows' => 5000,
        'model_rows' => 50,
        'model_bytes' => 16384,
        'max_steps' => 15,
        'deadline_seconds' => 180,
        'asks_per_minute' => 10,
        'knowledge_bytes' => 8192,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    |
    | Each answer is one queued job. Null uses the application's defaults.
    |
    | sync: Run the analysis inside the asking request instead. For tests and
    |       small apps; an answer can take a minute or more.
    |
    */

    'queue' => [
        'connection' => env('DROMEDARY_QUEUE_CONNECTION'),
        'name' => env('DROMEDARY_QUEUE'),
        'sync' => filter_var(env('DROMEDARY_QUEUE_SYNC', false), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Charts
    |--------------------------------------------------------------------------
    |
    | ttl: Seconds a chart's rows are cached, per chart and period, before its
    |      query runs again. A viewer can ask for fresh rows sooner.
    |
    */

    'charts' => [
        'ttl' => 300,
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | `php artisan dromedary:prune` deletes conversations older than this many
    | days; schedule it. Null keeps them forever. Pinned charts are kept.
    |
    */

    'retention_days' => null,

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    |
    | The table each record lives in. Change a name before the migrations run.
    | These tables are never offered to the agent, whatever a source lists.
    |
    */

    'tables' => [
        'conversations' => 'dromedary_conversations',
        'messages' => 'dromedary_messages',
        'steps' => 'dromedary_steps',
        'definitions' => 'dromedary_definitions',
        'verified_queries' => 'dromedary_verified_queries',
        'table_notes' => 'dromedary_table_notes',
        'charts' => 'dromedary_charts',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | enabled:    Serve the JSON API (DROMEDARY_ROUTES_ENABLED).
    | prefix:     Where it is served.
    | middleware: Runs behind Passport's `auth:api` by default. To keep another
    |             guard, replace `auth:api`, but always keep an authentication
    |             middleware here: without one anyone who reaches the routes
    |             can query your sources.
    |
    */

    'routes' => [
        'enabled' => filter_var(env('DROMEDARY_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'api/dromedary',
        'middleware' => ['api', 'auth:api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP
    |--------------------------------------------------------------------------
    |
    | Dromedary's MCP server: every API operation as a tool, so another agent
    | can ask a question and read the answer.
    |
    | web:   Serve it over HTTP at `route`, behind `middleware`. On by default
    |        (DROMEDARY_MCP_WEB_ENABLED); always keep an authentication
    |        middleware here.
    | local: Serve it over stdio as `php artisan mcp:start dromedary`. On only
    |        while APP_ENV is `local` (DROMEDARY_MCP_LOCAL_ENABLED).
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('DROMEDARY_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/dromedary',
            'middleware' => ['api', 'auth:api'],
        ],
        'local' => [
            'enabled' => filter_var(env('DROMEDARY_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'dromedary',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | enabled: On (the default, DROMEDARY_AUTHORIZATION_ENABLED), the JSON API
    |          and the MCP tools act as the signed-in user and check the
    |          policies below. Off, every signed-in caller may query every
    |          source and read every conversation. This is a security setting:
    |          leave it on in production.
    |
    | The bundled policies ask the abilities in `abilities` of the role store
    | (Guardian), or of the Gate without one, which denies an ability nobody
    | defined. To deny one source to someone who holds `query`, define the Gate
    | ability `dromedary.sources.query:{key}`; it is asked when it exists.
    |
    | `policies` is the policy the Gate uses for each Dromedary model.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('DROMEDARY_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'abilities' => [
        'query' => 'dromedary.sources.query',
        'view_any_conversation' => 'dromedary.conversations.view-any',
        'view_knowledge' => 'dromedary.knowledge.view',
        'manage_knowledge' => 'dromedary.knowledge.manage',
        'manage_charts' => 'dromedary.charts.manage',
        'view_audit' => 'dromedary.audit.view',
    ],

    'policies' => [
        ConversationModel::class => ConversationPolicy::class,
        MessageModel::class => MessagePolicy::class,
        StepModel::class => StepPolicy::class,
        DefinitionModel::class => DefinitionPolicy::class,
        VerifiedQueryModel::class => VerifiedQueryPolicy::class,
        TableNoteModel::class => TableNotePolicy::class,
        ChartModel::class => ChartPolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit
    |--------------------------------------------------------------------------
    |
    | Dromedary keeps no history of its own. refactor-circus/keen, the suite's
    | audit log, is installed with it: Keen records what people do in
    | Dromedary (questions asked, answers cancelled or verified, knowledge
    | changed, charts saved), and Dromedary serves that history through Keen
    | on the `GET /api/dromedary/history` route (dromedary.history.index, behind the
    | JSON API's middleware above) and the `list-dromedary-history-tool` MCP
    | tool. The analyst's own bookkeeping (each step it records, each answer it
    | settles, each chart it stores) is not audited; the steps are kept on the
    | answer instead. Guests are refused; the whole history needs the
    | dromedary.audit.view ability, one record's history `view` on it.
    |
    | enabled:             On by default (DROMEDARY_AUDIT_ENABLED). Off, Keen
    |                      records nothing of Dromedary's, the history route
    |                      answers 404 and the history tool is not offered.
    | keen.history.routes: Whether Dromedary registers its history route. On
    |                      by default (DROMEDARY_KEEN_HISTORY_ROUTES); only
    |                      the boolean true serves it. Re-run `route:cache`
    |                      after changing it.
    | keen.history.mcp:    Whether the MCP server offers the history tool. On
    |                      by default (DROMEDARY_KEEN_HISTORY_MCP); only the
    |                      boolean true offers it.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `dromedary.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('DROMEDARY_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'keen' => [
        'history' => [
            'routes' => filter_var(env('DROMEDARY_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('DROMEDARY_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (DROMEDARY_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `dromedary.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of Dromedary's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('DROMEDARY_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            QuestionAskedActionEvent::class => 'Question Asked',
            AnswerCancelledActionEvent::class => 'Answer Cancelled',
            AnswerVerifiedActionEvent::class => 'Answer Verified',
            AnswerResultSavedActionEvent::class => 'Answer Result Saved',
            ConversationDeletedActionEvent::class => 'Conversation Deleted',
            ChartSavedActionEvent::class => 'Chart Saved',
            ChartUnsavedActionEvent::class => 'Chart Unsaved',
            ChartUpdatedActionEvent::class => 'Chart Updated',
            DefinitionCreatedActionEvent::class => 'Definition Created',
            DefinitionUpdatedActionEvent::class => 'Definition Updated',
            DefinitionDeletedActionEvent::class => 'Definition Deleted',
            TableNoteCreatedActionEvent::class => 'Table Note Created',
            TableNoteUpdatedActionEvent::class => 'Table Note Updated',
            TableNoteDeletedActionEvent::class => 'Table Note Deleted',
            VerifiedQueryCreatedActionEvent::class => 'Verified Query Created',
            VerifiedQueryUpdatedActionEvent::class => 'Verified Query Updated',
            VerifiedQueryDeletedActionEvent::class => 'Verified Query Deleted',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | Dromedary requires refactor-circus/cortex. The analyst is a Cortex
    | concrete agent, `dromedary-analyst`: its prompt is versioned and can be
    | overridden in Cortex without a deploy. Its tools are locked, because its
    | safety depends on holding exactly the read-only ones. Cortex also pulls
    | Dromedary's MCP server and tools itself and offers them to its agents,
    | each tool as `dromedary__{tool}`; Dromedary calls nothing for that, and
    | Cortex reads this section.
    |
    | enabled: On by default (DROMEDARY_CORTEX_ENABLED). Off, Dromedary's
    |          tools are kept away from Cortex's agents and the analyst is not
    |          registered: it still runs, with the prompt it declares in code.
    | server:  The server's name in Cortex.
    | tools:   Limits which tools are offered (null offers all).
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('DROMEDARY_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'dromedary',
        'tools' => null,
    ],

];
