<?php

declare(strict_types=1);

use RefactorCircus\Dromedary\Domains\Source\Exceptions\QueryRejectedException;
use RefactorCircus\Dromedary\Domains\Source\Services\EsqlGuard;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Dromedary\Tests\Fixtures\Catalog\FakeSearchClient;

function catalog(): Source
{
    return Source::fromConfig('catalog', FakeSearchClient::source());
}

it('accepts a pipeline over what the source offers', function (string $query): void {
    expect((new EsqlGuard)->check(catalog(), $query))->toBe($query);
})->with([
    'an index' => 'FROM products | WHERE price > 100 | SORT price DESC | LIMIT 5',
    'a listed pattern' => 'FROM orders-* | STATS total = SUM(total) BY customer.id',
    'one index a pattern covers' => 'from orders-2026 | stats n = count(*)',
    'two tables' => 'FROM products, orders-* | LIMIT 1',
    'metadata' => 'FROM products METADATA _id, _index | KEEP _id, name',
    'a lookup join' => 'FROM orders-* | LOOKUP JOIN products ON name | KEEP name, total',
    'a pipe in a string' => 'FROM products | WHERE name == "a | COMPLETION b" | LIMIT 1',
    'a pipe in a triple-quoted string' => 'FROM products | WHERE name RLIKE """a|b""" | LIMIT 1',
    'inline stats' => 'FROM products | INLINE STATS top = MAX(price) | WHERE price == top',
]);

it('removes comments from what it returns', function (): void {
    expect((new EsqlGuard)->check(catalog(), "FROM products // all of them\n| LIMIT 1 /* one */"))
        ->toBe("FROM products  \n| LIMIT 1");
});

it('rejects what reaches beyond the source', function (string $query, string $reason): void {
    expect(fn () => (new EsqlGuard)->check(catalog(), $query))->toThrow(QueryRejectedException::class, $reason);
})->with([
    'nothing' => ['  ', 'the query is empty'],
    'only a comment' => ['// FROM products', 'the query is empty'],
    'another source command' => ['ROW a = 1', 'must start with FROM'],
    'show' => ['SHOW INFO', 'must start with FROM'],
    'a setting' => ['SET time_zone = "UTC"; FROM products', 'only one query'],
    'an index it does not offer' => ['FROM users | LIMIT 1', 'does not offer the index [users]'],
    'a second index it does not offer' => ['FROM products, users', 'does not offer the index [users]'],
    'a wider pattern' => ['FROM orders* | LIMIT 1', 'does not offer the index [orders*]'],
    'everything' => ['FROM * | LIMIT 1', 'does not offer the index [*]'],
    'a remote cluster' => ['FROM other:products', 'not a plain index name'],
    'a quoted index' => ['FROM "products"', 'not a plain index name'],
    'date math' => ['FROM <orders-{now/d}>', 'not a plain index name'],
    'an exclusion' => ['FROM orders-*, -orders-2020', 'not a plain index name'],
    'a subquery' => ['FROM products, (FROM users | LIMIT 1)', 'not a plain index name'],
    'an inference call' => ['FROM products | COMPLETION "summarise" WITH my_model', 'the command [completion] is not allowed'],
    'a rerank' => ['FROM products | RERANK "lock" ON name', 'the command [rerank] is not allowed'],
    'an enrich policy' => ['FROM products | ENRICH users_policy', 'the command [enrich] is not allowed'],
    'a fork' => ['FROM products | FORK (WHERE price > 1) (WHERE price < 1)', 'the command [fork] is not allowed'],
    'a bare inline' => ['FROM products | INLINE foo', 'the command [inline] is not allowed'],
    'a lookup of another index' => ['FROM products | LOOKUP JOIN users ON name', 'does not offer the index [users]'],
    'a lookup that is not a join' => ['FROM products | LOOKUP users ON name', 'LOOKUP is only allowed as LOOKUP JOIN'],
    'an empty command' => ['FROM products | | LIMIT 1', 'the command [] is not allowed'],
    'a command hidden behind a comment' => ['FROM products /* | LIMIT 1 */ | COMPLETION "x" WITH m', 'the command [completion] is not allowed'],
    'an open comment' => ['FROM products /* | LIMIT 1', 'a comment is not closed'],
    'an open string' => ['FROM products | WHERE name == "a', 'a string is not closed'],
    'an open field name' => ['FROM products | KEEP `name', 'a quoted field name is not closed'],
    'a pipe in a field name' => ['FROM products | KEEP `a|b`', 'may not contain a pipe'],
]);

it('rejects a query that names a hidden field', function (string $query, string $reason): void {
    expect(fn () => (new EsqlGuard)->check(catalog(), $query))->toThrow(QueryRejectedException::class, $reason);
})->with([
    'by name' => ['FROM orders-* | KEEP customer.email', 'the field [customer.email] is hidden'],
    'in any case' => ['FROM orders-* | WHERE Customer.Email == "a@b.c"', 'is hidden'],
    'by a field under it' => ['FROM orders-* | STATS VALUES(customer.email.keyword)', 'the field [customer.email.keyword] is hidden'],
    'in backticks' => ['FROM orders-* | EVAL x = `customer.email`', 'the field [customer.email] is hidden'],
    'by a hidden pattern' => ['FROM products | SORT internal.cost', 'the field [internal.cost] is hidden'],
    'through a search of every field' => ['FROM orders-* | WHERE QSTR("total: 5")', 'the function [QSTR] searches every field'],
    'through kql' => ['FROM orders-* | WHERE kql("total: 5")', 'the function [KQL] searches every field'],
]);

it('lets a hidden name stand inside a string', function (): void {
    expect((new EsqlGuard)->check(catalog(), 'FROM orders-* | WHERE customer.id == "customer.email"'))->toContain('customer.email');
});

it('allows a search of every field on a source that hides nothing', function (): void {
    $source = Source::fromConfig('open', ['driver' => 'elasticsearch', 'only' => ['products']]);

    expect((new EsqlGuard)->check($source, 'FROM products | WHERE QSTR("name: lock")'))->toContain('QSTR');
});

it('never offers an excepted index', function (): void {
    $source = Source::fromConfig('logs', ['driver' => 'elasticsearch', 'only' => ['logs-*'], 'except' => ['logs-audit']]);

    expect((new EsqlGuard)->check($source, 'FROM logs-app | LIMIT 1'))->toContain('logs-app');
    expect(fn () => (new EsqlGuard)->check($source, 'FROM logs-audit | LIMIT 1'))->toThrow(QueryRejectedException::class, 'does not offer');
});

it('does not read an index name as a field', function (): void {
    $source = Source::fromConfig('mail', ['driver' => 'elasticsearch', 'only' => ['email-*', 'products'], 'hidden_columns' => ['email']]);

    expect((new EsqlGuard)->check($source, 'FROM email-2026 | STATS n = COUNT(*)'))->toContain('email-2026')
        ->and((new EsqlGuard)->check($source, 'FROM products | LOOKUP JOIN email-2026 ON name | KEEP name'))->toContain('email-2026');

    expect(fn () => (new EsqlGuard)->check($source, 'FROM email-2026 | KEEP email'))->toThrow(QueryRejectedException::class, 'the field [email] is hidden');
});

it('allows a search of every field when the credentials cannot read the hidden fields either', function (): void {
    $source = Source::fromConfig('catalog', [...FakeSearchClient::source(), 'field_security' => true]);

    expect((new EsqlGuard)->check($source, 'FROM orders-* | WHERE QSTR("total: 5") | LIMIT 5'))->toContain('QSTR')
        ->and((new EsqlGuard)->check($source, 'FROM orders-* | WHERE KQL("total: 5")'))->toContain('KQL');

    expect(fn () => (new EsqlGuard)->check($source, 'FROM orders-* | KEEP customer.email'))->toThrow(QueryRejectedException::class, 'is hidden');
});
