<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\CreateVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\DeleteVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ListDefinitionsAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ListTableNotesAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ListVerifiedQueriesAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ShowDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\ShowVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateDefinitionAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateTableNoteAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Actions\UpdateVerifiedQueryAction;
use RefactorCircus\Dromedary\Domains\Knowledge\Contracts\Retriever;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\ListDefinitionsData;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateDefinitionData;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateTableNoteData;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\DefinitionModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\TableNoteModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Services\KeywordRetriever;
use RefactorCircus\Dromedary\Domains\Knowledge\Support\Knowledge;
use RefactorCircus\Dromedary\Domains\Source\Services\SourceRegistry;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;

function theShop(): Source
{
    return app(SourceRegistry::class)->find('shop');
}

function defineTerm(string $term, string $meaning = 'Meaning.', ?string $statement = null): DefinitionModel
{
    return app(CreateDefinitionAction::class)->execute(theShop(), new CreateDefinitionData($term, $meaning, $statement));
}

it('creates, shows, updates, lists and deletes a definition', function (): void {
    $definition = defineTerm('Big Order', 'An order over 25000 cents.', 'SELECT id FROM orders WHERE total > 25000');

    expect($definition->source)->toBe('shop')
        ->and($definition->slug)->toBe('big-order')
        ->and($definition->uuid)->toBeString()
        ->and(app(ShowDefinitionAction::class)->execute($definition)->is($definition))->toBeTrue();

    $updated = app(UpdateDefinitionAction::class)->execute($definition, UpdateDefinitionData::from(['meaning' => 'Over 250 dollars.', 'query' => null]));

    expect($updated->term)->toBe('Big Order')
        ->and($updated->meaning)->toBe('Over 250 dollars.')
        ->and($updated->query)->toBeNull();

    defineTerm('Active customer');

    $page = app(ListDefinitionsAction::class)->execute(theShop(), new ListDefinitionsData(perPage: 1));

    expect(collect($page->items())->pluck('term')->all())->toBe(['Active customer'])
        ->and($page->hasMorePages())->toBeTrue();

    app(DeleteDefinitionAction::class)->execute($definition);

    expect(DefinitionModel::query()->pluck('term')->all())->toBe(['Active customer']);
});

it('keeps a definition\'s slug in step with its term and unique per source', function (): void {
    $big = defineTerm('Big order');
    defineTerm('Small order');

    expect(fn () => defineTerm('Big  Order'))->toThrow(ValidationException::class, 'already defines');

    expect(fn () => app(UpdateDefinitionAction::class)->execute($big, UpdateDefinitionData::from(['term' => 'Small order'])))
        ->toThrow(ValidationException::class, 'already defines');

    expect(app(UpdateDefinitionAction::class)->execute($big, UpdateDefinitionData::from(['term' => 'Large order']))->slug)->toBe('large-order');
});

it('refuses knowledge query the guard would refuse', function (Closure $save): void {
    try {
        $save();
        $this->fail('The query should have been refused.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['query'])
            ->and($exception->errors()['query'][0])->toContain('Query rejected');
    }
})->with([
    'a definition' => [fn () => defineTerm('Gone', 'Deleted rows.', 'DELETE FROM orders')],
    'a definition on a hidden column' => [fn () => defineTerm('Mail', 'Emails.', 'SELECT email FROM customers')],
    'a definition update' => [fn () => app(UpdateDefinitionAction::class)->execute(defineTerm('Ok'), UpdateDefinitionData::from(['query' => 'DROP TABLE orders']))],
    'a verified query' => [fn () => app(CreateVerifiedQueryAction::class)->execute(theShop(), new CreateVerifiedQueryData('Secrets?', 'SELECT value FROM secrets'))],
    'a verified query update' => [function (): void {
        $query = app(CreateVerifiedQueryAction::class)->execute(theShop(), new CreateVerifiedQueryData('Count?', 'SELECT COUNT(*) FROM orders'));

        app(UpdateVerifiedQueryAction::class)->execute($query, UpdateVerifiedQueryData::from(['query' => 'UPDATE orders SET total = 0']));
    }],
]);

it('creates, shows, updates, lists and deletes a verified query', function (): void {
    $query = app(CreateVerifiedQueryAction::class)->execute(theShop(), new CreateVerifiedQueryData('How many orders?', 'SELECT COUNT(*) FROM orders'));

    expect(app(ShowVerifiedQueryAction::class)->execute($query)->question)->toBe('How many orders?');

    $updated = app(UpdateVerifiedQueryAction::class)->execute($query, UpdateVerifiedQueryData::from(['question' => 'How many orders are there?']));

    expect($updated->question)->toBe('How many orders are there?')
        ->and($updated->query)->toBe('SELECT COUNT(*) FROM orders')
        ->and(app(ListVerifiedQueriesAction::class)->execute(theShop())->items())->toHaveCount(1);

    app(DeleteVerifiedQueryAction::class)->execute($query);

    expect(VerifiedQueryModel::query()->count())->toBe(0);
});

it('creates, updates, lists and deletes a table note, one per table', function (): void {
    $note = app(CreateTableNoteAction::class)->execute(theShop(), new CreateTableNoteData('ORDERS', 'One row per order line.'));

    expect($note->table_name)->toBe('orders');

    expect(fn () => app(CreateTableNoteAction::class)->execute(theShop(), new CreateTableNoteData('orders', 'Again.')))
        ->toThrow(ValidationException::class, 'already has a note');

    expect(app(UpdateTableNoteAction::class)->execute($note, new UpdateTableNoteData('Totals in cents.'))->note)->toBe('Totals in cents.')
        ->and(app(ListTableNotesAction::class)->execute(theShop())->items())->toHaveCount(1);

    app(DeleteTableNoteAction::class)->execute($note);

    expect(TableNoteModel::query()->count())->toBe(0);
});

it('refuses a note on a table the source does not offer', function (string $table): void {
    try {
        app(CreateTableNoteAction::class)->execute(theShop(), new CreateTableNoteData($table, 'Note.'));
        $this->fail('The table should have been refused.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['table']);
    }
})->with(['secrets', 'nope']);

it('retrieves definitions and notes, then verified queries by relevance', function (): void {
    defineTerm('Big order', 'Over 25000 cents.');
    app(CreateTableNoteAction::class)->execute(theShop(), new CreateTableNoteData('orders', 'One row per line.'));

    $create = fn (string $question, string $statement) => app(CreateVerifiedQueryAction::class)->execute(theShop(), new CreateVerifiedQueryData($question, $statement));

    $create('How many customers are in each country?', 'SELECT country, COUNT(*) FROM customers GROUP BY country');
    $create('What is the revenue per product line?', 'SELECT line FROM products');
    $create('Which product line has the most revenue this month?', 'SELECT line, price FROM products');

    $knowledge = app(Retriever::class)->for(theShop(), 'Show revenue by product line for the month');

    expect(app(Retriever::class))->toBeInstanceOf(KeywordRetriever::class)
        ->and(array_map(fn ($definition) => $definition->term, $knowledge->definitions))->toBe(['Big order'])
        ->and(array_map(fn ($note) => $note->table_name, $knowledge->notes))->toBe(['orders'])
        ->and(array_map(fn ($query) => $query->question, $knowledge->queries))->toBe([
            'Which product line has the most revenue this month?',
            'What is the revenue per product line?',
        ]);
});

it('keeps retrieved knowledge within its budget', function (): void {
    defineTerm('Aaa', str_repeat('a', 300));
    defineTerm('Bbb', str_repeat('b', 300));
    app(CreateVerifiedQueryAction::class)->execute(theShop(), new CreateVerifiedQueryData('Revenue per line?', 'SELECT line FROM products'));

    config()->set('dromedary.limits.knowledge_bytes', 400);

    $knowledge = app(Retriever::class)->for(theShop(), 'Revenue per line?');

    expect(array_map(fn ($definition) => $definition->term, $knowledge->definitions))->toBe(['Aaa'])
        ->and($knowledge->queries)->toHaveCount(1);
});

it('lets a host bind its own retriever', function (): void {
    app()->bind(Retriever::class, fn (): Retriever => new class implements Retriever
    {
        public function for(Source $source, string $question): Knowledge
        {
            return new Knowledge;
        }
    });

    defineTerm('Ignored');

    expect(app(Retriever::class)->for(theShop(), 'anything')->isEmpty())->toBeTrue();
});
