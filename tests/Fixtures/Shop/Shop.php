<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Tests\Fixtures\Shop;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The database tests ask about, on the `shop` connection: customers (with an
 * email the source hides), products, orders, and a `secrets` table the source
 * leaves out.
 */
final class Shop
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function sources(): array
    {
        return [
            'shop' => [
                'connection' => 'shop',
                'label' => 'Shop',
                'except' => ['secrets'],
                'hidden_columns' => ['customers.email'],
                'share_rows' => true,
                'notes' => 'Order totals are in cents.',
            ],
        ];
    }

    public static function migrate(): void
    {
        $schema = Schema::connection('shop');

        $schema->create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('country', 2);
        });

        $schema->create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('line');
            $table->unsignedInteger('price');
        });

        $schema->create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('product_id')->constrained('products');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('total');
            $table->date('ordered_on');
        });

        $schema->create('secrets', function (Blueprint $table): void {
            $table->id();
            $table->string('value');
        });

        $db = DB::connection('shop');

        $db->table('customers')->insert([
            ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com', 'country' => 'GB'],
            ['id' => 2, 'name' => 'Grace Hopper', 'email' => 'grace@example.com', 'country' => 'US'],
            ['id' => 3, 'name' => 'Alan Turing', 'email' => 'alan@example.com', 'country' => 'GB'],
        ]);

        $db->table('products')->insert([
            ['id' => 1, 'name' => 'Mortise lock', 'line' => 'locks', 'price' => 12000],
            ['id' => 2, 'name' => 'Door closer', 'line' => 'closers', 'price' => 8000],
            ['id' => 3, 'name' => 'Exit device', 'line' => 'exits', 'price' => 30000],
        ]);

        $db->table('orders')->insert([
            ['id' => 1, 'customer_id' => 1, 'product_id' => 1, 'quantity' => 2, 'total' => 24000, 'ordered_on' => '2026-01-10'],
            ['id' => 2, 'customer_id' => 2, 'product_id' => 2, 'quantity' => 1, 'total' => 8000, 'ordered_on' => '2026-01-12'],
            ['id' => 3, 'customer_id' => 2, 'product_id' => 3, 'quantity' => 1, 'total' => 30000, 'ordered_on' => '2026-02-01'],
            ['id' => 4, 'customer_id' => 3, 'product_id' => 1, 'quantity' => 5, 'total' => 60000, 'ordered_on' => '2026-02-03'],
        ]);

        $db->table('secrets')->insert(['id' => 1, 'value' => 'hunter2']);
    }
}
