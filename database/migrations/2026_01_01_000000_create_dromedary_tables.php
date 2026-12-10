<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RefactorCircus\Dromedary\Support\Tables;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Tables::name('conversations'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            // Morph columns rather than a foreign key: the host's user model
            // and its key type are its own.
            $table->string('user_type')->nullable();
            $table->string('user_id')->nullable();
            // The key of the source in `dromedary.sources`.
            $table->string('source', 64);
            $table->string('title');
            $table->timestamps();

            $table->index(['user_type', 'user_id', 'id']);
            $table->index('source');
        });

        Schema::create(Tables::name('messages'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('conversation_id')->constrained(Tables::name('conversations'))->cascadeOnDelete();
            $table->string('role', 16);
            $table->longText('content')->nullable();
            // Answers only: pending, running, answered, failed, cancelled.
            $table->string('status', 16)->nullable();
            $table->text('failure')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->json('usage')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
        });

        Schema::create(Tables::name('steps'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained(Tables::name('messages'))->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('tool', 64);
            // The query, table name or chart title the tool was called with;
            // never result rows.
            $table->longText('input')->nullable();
            $table->unsignedInteger('row_count')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['message_id', 'position']);
        });

        Schema::create(Tables::name('definitions'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('source', 64);
            $table->string('term');
            $table->string('slug');
            $table->text('meaning');
            $table->longText('query')->nullable();
            $table->timestamps();

            $table->unique(['source', 'slug']);
        });

        Schema::create(Tables::name('verified_queries'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('source', 64);
            $table->text('question');
            $table->longText('query');
            $table->timestamps();

            $table->index('source');
        });

        Schema::create(Tables::name('table_notes'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('source', 64);
            $table->string('table_name');
            $table->text('note');
            $table->timestamps();

            $table->unique(['source', 'table_name']);
        });

        Schema::create(Tables::name('charts'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('message_id')->nullable()->constrained(Tables::name('messages'))->nullOnDelete();
            $table->string('source', 64);
            $table->string('title');
            $table->json('spec');
            $table->longText('query');
            $table->timestamps();

            $table->index('source');
        });

        Schema::create(Tables::name('dashboards'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('source', 64);
            $table->string('name');
            $table->timestamps();

            $table->index('source');
        });

        Schema::create(Tables::name('dashboard_chart'), function (Blueprint $table): void {
            $table->foreignId('dashboard_id')->constrained(Tables::name('dashboards'))->cascadeOnDelete();
            $table->foreignId('chart_id')->constrained(Tables::name('charts'))->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);

            $table->primary(['dashboard_id', 'chart_id']);
        });
    }

    public function down(): void
    {
        foreach (['dashboard_chart', 'dashboards', 'charts', 'table_notes', 'verified_queries', 'definitions', 'steps', 'messages', 'conversations'] as $table) {
            Schema::dropIfExists(Tables::name($table));
        }
    }
};
