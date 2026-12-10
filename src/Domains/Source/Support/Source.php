<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Support;

use RefactorCircus\Dromedary\Support\Tables;

/**
 * One entry of `dromedary.sources`: a database connection or a set of
 * Elasticsearch indices people may ask about, and what of it they may see.
 */
final readonly class Source
{
    public const string DATABASE = 'database';

    public const string ELASTICSEARCH = 'elasticsearch';

    /**
     * @param  string  $driver  Which engine reads the source.
     * @param  bool  $fieldSecurity  Whether the source's credentials cannot read its hidden columns either.
     * @param  list<string>  $only  Only these tables, when not empty.
     * @param  list<string>  $except  Every table but these.
     * @param  list<string>  $hiddenColumns  `table.column` names, lower-case.
     */
    public function __construct(
        public string $key,
        public string $connection,
        public string $label,
        public array $only = [],
        public array $except = [],
        public array $hiddenColumns = [],
        public bool $shareRows = true,
        public string $notes = '',
        public string $driver = self::DATABASE,
        public bool $fieldSecurity = false,
    ) {}

    /**
     * @param  array<array-key, mixed>  $config
     */
    public static function fromConfig(string $key, array $config): self
    {
        $connection = $config['connection'] ?? null;
        $label = $config['label'] ?? null;
        $notes = $config['notes'] ?? null;
        $driver = $config['driver'] ?? null;

        return new self(
            key: $key,
            connection: is_string($connection) && $connection !== '' ? $connection : $key,
            label: is_string($label) && $label !== '' ? $label : $key,
            only: self::names($config['only'] ?? []),
            except: self::names($config['except'] ?? []),
            hiddenColumns: self::names($config['hidden_columns'] ?? []),
            shareRows: ($config['share_rows'] ?? true) !== false,
            notes: is_string($notes) ? $notes : '',
            driver: is_string($driver) && $driver !== '' ? strtolower($driver) : self::DATABASE,
            fieldSecurity: ($config['field_security'] ?? false) === true,
        );
    }

    /**
     * Whether the source offers the table. Dromedary's own tables are never
     * offered, whatever the source lists.
     */
    public function exposes(string $table): bool
    {
        $table = strtolower($table);

        if (in_array($table, array_map(strtolower(...), array_map(Tables::name(...), array_keys(Tables::DEFAULTS))), true)) {
            return false;
        }

        if ($this->only !== [] && ! in_array($table, $this->only, true)) {
            return false;
        }

        return ! in_array($table, $this->except, true);
    }

    public function hides(string $table, string $column): bool
    {
        return in_array(strtolower($table).'.'.strtolower($column), $this->hiddenColumns, true);
    }

    /**
     * The hidden columns of a table, lower-case.
     *
     * @return list<string>
     */
    public function hiddenIn(string $table): array
    {
        $prefix = strtolower($table).'.';

        return array_values(array_map(
            fn (string $name): string => substr($name, strlen($prefix)),
            array_filter($this->hiddenColumns, fn (string $name): bool => str_starts_with($name, $prefix)),
        ));
    }

    /**
     * The tables that have a hidden column, lower-case.
     *
     * @return list<string>
     */
    public function tablesWithHiddenColumns(): array
    {
        return array_values(array_unique(array_map(fn (string $name): string => (string) strstr($name, '.', true), $this->hiddenColumns)));
    }

    /**
     * @return list<string>
     */
    private static function names(mixed $value): array
    {
        return array_values(array_map(
            fn (mixed $name): string => strtolower(is_scalar($name) ? (string) $name : ''),
            is_array($value) ? $value : [],
        ));
    }
}
