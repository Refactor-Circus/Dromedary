<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Source\Contracts\SchemaReader;
use RefactorCircus\Dromedary\Domains\Source\Dialects\MySqlDialect;
use RefactorCircus\Dromedary\Domains\Source\Dialects\PostgresDialect;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\SourceException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\UnsupportedDriverException;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Support\Tables;

it('has no source on a fresh install', function (): void {
    expect((require dirname(__DIR__, 3).'/config/dromedary.php')['sources'])->toBe([]);
});

it('reads its sources from config', function (): void {
    $source = app(SourceRegistry::class)->find('shop');

    expect(array_keys(app(SourceRegistry::class)->all()))->toBe(['shop'])
        ->and($source->connection)->toBe('shop')
        ->and($source->label)->toBe('Shop')
        ->and($source->except)->toBe(['secrets'])
        ->and($source->hiddenColumns)->toBe(['customers.email'])
        ->and($source->shareRows)->toBeTrue()
        ->and($source->notes)->toBe('Order totals are in cents.');
});

it('refuses a source nobody configured', function (): void {
    app(SourceRegistry::class)->find('warehouse');
})->throws(SourceException::class, 'No data source [warehouse] is configured');

it('refuses an unsupported driver when the source is used, not at boot', function (): void {
    config()->set('database.connections.legacy', ['driver' => 'sqlsrv', 'host' => 'localhost', 'database' => 'x']);
    config()->set('dromedary.sources.legacy', ['connection' => 'legacy']);

    $source = app(SourceRegistry::class)->find('legacy');

    expect(fn () => app(SourceRegistry::class)->dialect($source))->toThrow(UnsupportedDriverException::class, 'sqlsrv');
});

it('picks the dialect by driver', function (): void {
    $registry = app(SourceRegistry::class);

    expect($registry->dialect($registry->find('shop'))->name())->toBe('SQLite')
        ->and((new MySqlDialect)->name())->toBe('MySQL')
        ->and((new MySqlDialect(mariaDb: true))->name())->toBe('MariaDB')
        ->and((new PostgresDialect)->name())->toBe('PostgreSQL');
});

it('offers only the tables and columns the source allows', function (): void {
    $source = app(SourceRegistry::class)->find('shop');
    $tables = app(SchemaReader::class)->tables($source);

    expect(array_keys($tables))->toEqualCanonicalizing(['customers', 'orders', 'products'])
        ->and($tables['customers']->columnNames())->toBe(['id', 'name', 'country'])
        ->and($tables['customers']->primaryKey)->toBe(['id'])
        ->and(app(SchemaReader::class)->allTableNames($source))->toContain('secrets');

    expect(collect($tables['orders']->foreignKeys)->pluck('references')->all())->toEqualCanonicalizing(['customers', 'products']);
});

it('honours an only list', function (): void {
    config()->set('dromedary.sources.shop.only', ['products']);
    config()->set('dromedary.sources.shop.except', []);

    expect(array_keys(app(SchemaReader::class)->tables(app(SourceRegistry::class)->find('shop'))))->toBe(['products']);
});

it('never offers its own tables', function (): void {
    config()->set('dromedary.sources.self', ['connection' => 'testing']);

    $tables = array_keys(app(SchemaReader::class)->tables(app(SourceRegistry::class)->find('self')));

    expect($tables)->toContain('users')
        ->and(array_intersect($tables, array_map(Tables::name(...), array_keys(Tables::DEFAULTS))))->toBe([]);
});

it('answers a validation error for a table the source does not offer', function (string $table): void {
    app(SchemaReader::class)->describe(app(SourceRegistry::class)->find('shop'), $table);
})->with(['secrets', 'nope'])->throws(ValidationException::class);

it('caches the schema until it is forgotten', function (): void {
    $source = app(SourceRegistry::class)->find('shop');
    $reader = app(SchemaReader::class);

    $reader->tables($source);
    Schema::connection('shop')->create('returns', fn ($table) => $table->id());

    expect(array_keys($reader->tables($source)))->not->toContain('returns');

    $this->artisan('dromedary:schema', ['source' => 'shop', '--refresh' => true])->assertSuccessful();

    expect(array_keys($reader->tables($source)))->toContain('returns');
});

it('fails the schema command for an unknown source', function (): void {
    $this->artisan('dromedary:schema', ['source' => 'warehouse'])->assertFailed();
});
