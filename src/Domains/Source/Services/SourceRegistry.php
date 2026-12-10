<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolverInterface;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Dialect;
use RefactorCircus\Dromedary\Domains\Source\Dialects\MySqlDialect;
use RefactorCircus\Dromedary\Domains\Source\Dialects\PostgresDialect;
use RefactorCircus\Dromedary\Domains\Source\Dialects\SqliteDialect;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\SourceException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\UnsupportedDriverException;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * The data sources of `dromedary.sources`. Nothing else names a connection
 * to query, so a source that is not configured cannot be reached.
 */
final class SourceRegistry
{
    public function __construct(
        private readonly Repository $config,
        private readonly ConnectionResolverInterface $connections,
    ) {}

    /**
     * @return array<string, Source>
     */
    public function all(): array
    {
        $sources = [];

        foreach ((array) $this->config->get('dromedary.sources', []) as $key => $source) {
            if (is_array($source)) {
                $sources[(string) $key] = Source::fromConfig((string) $key, $source);
            }
        }

        return $sources;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function find(string $key): Source
    {
        return $this->all()[$key] ?? throw SourceException::forKey($key);
    }

    public function connection(Source $source): Connection
    {
        $connection = $this->connections->connection($source->connection);

        if (! $connection instanceof Connection) {
            throw UnsupportedDriverException::forDriver($source->key, $connection::class);
        }

        return $connection;
    }

    /**
     * How the source's database is queried read-only; a driver Dromedary
     * cannot hold read-only is refused here, when the source is first used.
     */
    public function dialect(Source $source): Dialect
    {
        $driver = $this->connection($source)->getDriverName();

        return match ($driver) {
            'mysql' => new MySqlDialect,
            'mariadb' => new MySqlDialect(mariaDb: true),
            'pgsql' => new PostgresDialect,
            'sqlite' => new SqliteDialect,
            default => throw UnsupportedDriverException::forDriver($source->key, $driver),
        };
    }
}
