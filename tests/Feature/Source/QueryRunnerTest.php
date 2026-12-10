<?php

declare(strict_types=1);

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Source\Contracts\StatementGuard;
use RefactorCircus\Dromedary\Domains\Source\Dialects\MySqlDialect;
use RefactorCircus\Dromedary\Domains\Source\Dialects\PostgresDialect;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryFailedException;
use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryRunner;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

function shop(): Source
{
    return app(SourceRegistry::class)->find('shop');
}

/**
 * A guard that lets everything through, to prove the transaction is
 * read-only on its own.
 */
function weakenGuard(): void
{
    app()->bind(StatementGuard::class, fn (): StatementGuard => new class implements StatementGuard
    {
        public function check(Source $source, string $statement): string
        {
            return $statement;
        }
    });
}

it('runs a read and returns its rows', function (): void {
    $result = app(QueryRunner::class)->run(shop(), 'SELECT name, price FROM products ORDER BY price DESC');

    expect($result->columns)->toBe(['name', 'price'])
        ->and($result->rowCount)->toBe(3)
        ->and($result->truncated)->toBeFalse()
        ->and($result->rows[0])->toBe(['name' => 'Exit device', 'price' => 30000]);
});

it('caps the rows it reads', function (): void {
    $result = app(QueryRunner::class)->run(shop(), 'SELECT id FROM orders ORDER BY id', 2);

    expect($result->rowCount)->toBe(2)
        ->and($result->truncated)->toBeTrue()
        ->and(array_column($result->rows, 'id'))->toBe([1, 2]);
});

it('caps at limits.max_rows by default', function (): void {
    config()->set('dromedary.limits.max_rows', 3);

    expect(app(QueryRunner::class)->run(shop(), 'SELECT id FROM orders')->rowCount)->toBe(3);
});

it('runs the guard first', function (): void {
    app(QueryRunner::class)->run(shop(), 'DELETE FROM products');
})->throws(QueryRejectedException::class);

it('cannot write even when the guard lets a write through', function (string $statement): void {
    weakenGuard();

    expect(fn () => app(QueryRunner::class)->run(shop(), $statement))->toThrow(QueryFailedException::class);

    expect(DB::connection('shop')->getSchemaBuilder()->hasTable('products'))->toBeTrue()
        ->and(DB::connection('shop')->table('products')->count())->toBe(3)
        ->and(DB::connection('shop')->table('products')->where('price', 0)->count())->toBe(0);
})->with([
    'delete' => ['DELETE FROM products'],
    'update' => ['UPDATE products SET price = 0'],
    'insert' => ["INSERT INTO products (name, line, price) VALUES ('x', 'y', 1)"],
    'drop' => ['DROP TABLE products'],
]);

it('leaves the connection writable for the host afterwards', function (): void {
    app(QueryRunner::class)->run(shop(), 'SELECT 1 AS one');

    DB::connection('shop')->table('products')->insert(['name' => 'Hinge', 'line' => 'hinges', 'price' => 500]);

    expect(DB::connection('shop')->table('products')->count())->toBe(4)
        ->and(DB::connection('shop')->transactionLevel())->toBe(0);
});

it('wraps a database failure and keeps the driver exception', function (): void {
    try {
        app(QueryRunner::class)->run(shop(), 'SELECT nope FROM products');
        $this->fail('The query should have failed.');
    } catch (QueryFailedException $exception) {
        expect($exception->getMessage())->toContain('Query on [shop] failed')->toContain('nope')
            ->and($exception->getPrevious())->toBeInstanceOf(Throwable::class);
    }

    // The failed query's transaction was rolled back and the connection reads again.
    expect(app(QueryRunner::class)->run(shop(), 'SELECT COUNT(*) AS n FROM products')->rows[0]['n'])->toBe(3);
});

it('drops a hidden column from a result whatever the guard let through', function (): void {
    weakenGuard();

    $result = app(QueryRunner::class)->run(shop(), 'SELECT name, email FROM customers ORDER BY id');

    expect($result->rows[0])->toBe(['name' => 'Ada Lovelace']);
});

it('samples only the columns it is given', function (): void {
    $result = app(QueryRunner::class)->sample(shop(), 'customers', ['id', 'name'], 2);

    expect($result->rowCount)->toBe(2)
        ->and(array_keys($result->rows[0]))->toBe(['id', 'name']);
});

/**
 * @return array{0: Connection, 1: ArrayObject<int, string>}
 */
function recordingConnection(): array
{
    /** @var ArrayObject<int, string> $statements */
    $statements = new ArrayObject;
    $connection = Mockery::mock(Connection::class);
    $connection->shouldReceive('unprepared')->andReturnUsing(function (string $statement) use ($statements): bool {
        $statements[] = $statement;

        return true;
    });

    return [$connection, $statements];
}

it('opens a read-only transaction with a statement timeout on each database', function (object $dialect, array $open): void {
    [$connection, $statements] = recordingConnection();

    $dialect->open($connection, 15000);
    $dialect->close($connection);

    expect($statements->getArrayCopy())->toBe([...$open, 'ROLLBACK']);
})->with([
    'mysql' => [new MySqlDialect, ['SET SESSION MAX_EXECUTION_TIME = 15000', 'START TRANSACTION READ ONLY']],
    'mariadb' => [new MySqlDialect(mariaDb: true), ['SET SESSION max_statement_time = 15', 'START TRANSACTION READ ONLY']],
    'postgres' => [new PostgresDialect, ['BEGIN TRANSACTION READ ONLY', 'SET LOCAL statement_timeout = 15000']],
]);

it('quotes identifiers per database', function (): void {
    expect((new MySqlDialect)->quote('or`der'))->toBe('`or``der`')
        ->and((new PostgresDialect)->quote('or"der'))->toBe('"or""der"');
});
