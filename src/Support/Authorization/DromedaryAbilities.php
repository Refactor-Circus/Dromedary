<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Support\Authorization;

use RefactorCircus\Keystone\Authorization\Abilities;

/**
 * The abilities Dromedary checks, declared in Keystone's `Abilities` registry
 * from `DromedaryServiceProvider::boot()`, so a role store can list and grant
 * them. The bundled policies ask them by the names in `dromedary.abilities`.
 */
final class DromedaryAbilities
{
    public const string QUERY = 'dromedary.sources.query';

    public const string VIEW_ANY_CONVERSATION = 'dromedary.conversations.view-any';

    public const string VIEW_KNOWLEDGE = 'dromedary.knowledge.view';

    public const string MANAGE_KNOWLEDGE = 'dromedary.knowledge.manage';

    public const string VIEW_DASHBOARDS = 'dromedary.dashboards.view';

    public const string MANAGE_DASHBOARDS = 'dromedary.dashboards.manage';

    public const string VIEW_AUDIT = 'dromedary.audit.view';

    /**
     * Every ability Dromedary declares, with its description.
     *
     * @var array<string, string>
     */
    public const array ABILITIES = [
        self::QUERY => 'Ask questions about the configured data sources.',
        self::VIEW_ANY_CONVERSATION => 'Read and delete other people\'s conversations.',
        self::VIEW_KNOWLEDGE => 'Read definitions, verified queries and table notes.',
        self::MANAGE_KNOWLEDGE => 'Create, change and delete definitions, verified queries and table notes, and mark answers correct.',
        self::VIEW_DASHBOARDS => 'View dashboards and their charts.',
        self::MANAGE_DASHBOARDS => 'Create, change and delete dashboards, and pin charts to them.',
        self::VIEW_AUDIT => "Read Dromedary's whole history in the audit log.",
    ];

    /**
     * The abilities the built-in `member` role gets; `admin` gets all.
     *
     * @var list<string>
     */
    public const array MEMBER = [self::QUERY, self::VIEW_KNOWLEDGE, self::VIEW_DASHBOARDS];

    /**
     * The config key (under `dromedary.abilities`) of each ability.
     *
     * @var array<string, string>
     */
    public const array KEYS = [
        'query' => self::QUERY,
        'view_any_conversation' => self::VIEW_ANY_CONVERSATION,
        'view_knowledge' => self::VIEW_KNOWLEDGE,
        'manage_knowledge' => self::MANAGE_KNOWLEDGE,
        'view_dashboards' => self::VIEW_DASHBOARDS,
        'manage_dashboards' => self::MANAGE_DASHBOARDS,
        'view_audit' => self::VIEW_AUDIT,
    ];

    public static function define(Abilities $abilities): void
    {
        foreach (self::ABILITIES as $ability => $description) {
            $abilities->define($ability, $description, self::grantTo($ability));
        }
    }

    /**
     * The default roles an ability is granted to.
     *
     * @return array<int, string>
     */
    public static function grantTo(string $ability): array
    {
        if (! array_key_exists($ability, self::ABILITIES)) {
            return [];
        }

        return in_array($ability, self::MEMBER, true) ? ['admin', 'member'] : ['admin'];
    }

    /**
     * The ability name configured under `dromedary.abilities.{key}`, or
     * Dromedary's own.
     */
    public static function name(string $key): string
    {
        $ability = config('dromedary.abilities.'.$key);

        return is_string($ability) && $ability !== '' ? $ability : self::KEYS[$key];
    }
}
