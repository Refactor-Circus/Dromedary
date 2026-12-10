<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Support;

use RefactorCircus\Keystone\Database\Tables as KeystoneTables;

/**
 * The table each of Dromedary's records lives in, from the `dromedary.tables`
 * config key. Models and the migration ask here, so renaming a table is one
 * config change made before the migrations run.
 */
final class Tables extends KeystoneTables
{
    protected const string CONFIG = 'dromedary.tables';

    /**
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'conversations' => 'dromedary_conversations',
        'messages' => 'dromedary_messages',
        'steps' => 'dromedary_steps',
        'definitions' => 'dromedary_definitions',
        'verified_queries' => 'dromedary_verified_queries',
        'table_notes' => 'dromedary_table_notes',
        'charts' => 'dromedary_charts',
        'dashboards' => 'dromedary_dashboards',
        'dashboard_chart' => 'dromedary_dashboard_chart',
    ];
}
