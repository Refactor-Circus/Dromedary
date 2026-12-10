<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Source\Services;

use Illuminate\Contracts\Container\Container;
use RefactorCircus\Dromedary\Domains\Source\Contracts\Engine;
use RefactorCircus\Dromedary\Domains\Source\Engines\DatabaseEngine;
use RefactorCircus\Dromedary\Domains\Source\Engines\ElasticsearchEngine;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\UnsupportedDriverException;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

/**
 * The engine each source driver is read with.
 */
final class Engines
{
    /**
     * @var array<string, class-string<Engine>>
     */
    private array $drivers = [
        Source::DATABASE => DatabaseEngine::class,
        Source::ELASTICSEARCH => ElasticsearchEngine::class,
    ];

    public function __construct(private readonly Container $container) {}

    public function for(Source $source): Engine
    {
        $engine = $this->drivers[$source->driver]
            ?? throw UnsupportedDriverException::forSourceDriver($source->key, $source->driver, array_keys($this->drivers));

        return $this->container->make($engine);
    }

    /**
     * Read sources of a driver with an engine of your own.
     *
     * @param  class-string<Engine>  $engine
     */
    public function extend(string $driver, string $engine): void
    {
        $this->drivers[$driver] = $engine;
    }
}
