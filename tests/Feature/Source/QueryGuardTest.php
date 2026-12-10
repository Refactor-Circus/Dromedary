<?php

declare(strict_types=1);

use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Services\QueryGuard;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;

function guard(string $statement): string
{
    return app(QueryGuard::class)->check(app(SourceRegistry::class)->find('shop'), $statement);
}

it('rejects everything but a single read', function (string $statement): void {
    expect(fn () => guard($statement))->toThrow(QueryRejectedException::class);
})->with([
    'empty' => [''],
    'only a comment' => ['-- nothing'],
    'insert' => ["INSERT INTO products (name) VALUES ('x')"],
    'update' => ['UPDATE products SET price = 0'],
    'delete' => ['DELETE FROM products'],
    'drop' => ['DROP TABLE products'],
    'alter' => ['ALTER TABLE products ADD COLUMN x int'],
    'truncate' => ['TRUNCATE products'],
    'create' => ['CREATE TABLE x (id int)'],
    'grant' => ['GRANT ALL ON products TO PUBLIC'],
    'call' => ['CALL refresh()'],
    'set' => ['SET SESSION TRANSACTION READ WRITE'],
    'pragma' => ['PRAGMA query_only = OFF'],
    'attach' => ["ATTACH DATABASE 'x.db' AS x"],
    'copy' => ["COPY products TO '/tmp/x'"],
    'explain' => ['EXPLAIN ANALYZE DELETE FROM products'],
    'stacked' => ['SELECT 1; DROP TABLE products'],
    'stacked after a comment' => ['SELECT 1 /* x */ ; DELETE FROM products'],
    'data-modifying cte' => ['WITH gone AS (DELETE FROM products RETURNING *) SELECT * FROM gone'],
    'cte update' => ['WITH x AS (UPDATE products SET price = 1 RETURNING id) SELECT id FROM x'],
    'into outfile' => ["SELECT name FROM products INTO OUTFILE '/tmp/x'"],
    'into dumpfile' => ["SELECT name FROM products INTO DUMPFILE '/tmp/x'"],
    'select into table' => ['SELECT name INTO copy_of FROM products'],
    'for update' => ['SELECT id FROM products FOR UPDATE'],
    'for share' => ['SELECT id FROM products FOR SHARE'],
    'lock in share mode' => ['SELECT id FROM products LOCK IN SHARE MODE'],
    'load_file' => ["SELECT LOAD_FILE('/etc/passwd')"],
    'pg_read_file' => ["SELECT pg_read_file('/etc/passwd')"],
    'pg_sleep' => ['SELECT pg_sleep(10)'],
    'sleep' => ['SELECT SLEEP(10)'],
    'benchmark' => ['SELECT BENCHMARK(1000000, MD5(1))'],
    'dblink' => ["SELECT * FROM dblink('host=x', 'select 1') AS t(a int)"],
    'lo_import' => ["SELECT lo_import('/etc/passwd')"],
    'set_config' => ["SELECT set_config('transaction_read_only', 'off', false)"],
    'system variable' => ['SELECT @@version'],
    'user variable' => ['SELECT @a := 1'],
    'information_schema' => ['SELECT table_name FROM information_schema.tables'],
    'sqlite_master' => ['SELECT name FROM sqlite_master'],
    'quoted sqlite_master' => ['SELECT name FROM "sqlite_master"'],
    'pg_catalog' => ['SELECT * FROM pg_catalog.pg_user'],
    'mysql schema' => ['SELECT user FROM mysql.user'],
    'executable comment' => ['SELECT 1 /*! ; DROP TABLE products */ ; DROP TABLE products'],
    'backslash in a string' => ["SELECT '\\' ; DROP TABLE products --'"],
    'dollar quoting' => ['SELECT $$ x $$'],
    'unclosed quote' => ["SELECT 'abc"],
    'unclosed comment' => ['SELECT 1 /* never ends'],
]);

it('accepts reads, and keywords that are only data', function (string $statement): void {
    expect(guard($statement))->toBeString()->not->toBe('');
})->with([
    'simple' => ['SELECT name, price FROM products'],
    'lower case with semicolon' => ['select name from products;'],
    'cte' => ['WITH top AS (SELECT product_id, SUM(total) AS revenue FROM orders GROUP BY product_id) SELECT * FROM top'],
    'parenthesised' => ['(SELECT id FROM products) UNION (SELECT id FROM orders)'],
    'keyword in a string' => ["SELECT 'drop table products; delete' AS note"],
    'keyword as a quoted identifier' => ['SELECT "update", "delete" FROM products'],
    'count star on a table with hidden columns' => ['SELECT COUNT(*) FROM customers'],
    'doubled quote' => ["SELECT 'it''s' AS note"],
    'comment' => ["SELECT name -- the name\nFROM products /* all of them */"],
    'star on a table without hidden columns' => ['SELECT * FROM products'],
]);

it('executes what it analysed: comments are removed', function (): void {
    expect(guard("SELECT name -- trailing\nFROM products /* x */ ;"))->toBe("SELECT name \nFROM products");
});

it('rejects what the source hides', function (string $statement, string $reason): void {
    expect(fn () => guard($statement))->toThrow(QueryRejectedException::class, $reason);
})->with([
    'a table the source leaves out' => ['SELECT value FROM secrets', 'table [secrets] is not available'],
    'a quoted hidden table' => ['SELECT value FROM "SECRETS"', 'table [secrets] is not available'],
    'a hidden column' => ['SELECT email FROM customers', 'column [customers.email] is not available'],
    'a hidden column, aliased and qualified' => ['SELECT c."Email" AS e FROM customers c', 'column [customers.email] is not available'],
    'a hidden column in a filter' => ["SELECT name FROM customers WHERE email LIKE 'a%'", 'column [customers.email] is not available'],
    'star on a table with hidden columns' => ['SELECT * FROM customers', '* cannot be used'],
    'qualified star' => ['SELECT c.* FROM customers c', '* cannot be used'],
    'star after a column' => ['SELECT name, * FROM customers', '* cannot be used'],
    'whole rows as json' => ['SELECT row_to_json(c) FROM customers c', 'row_to_json'],
]);
