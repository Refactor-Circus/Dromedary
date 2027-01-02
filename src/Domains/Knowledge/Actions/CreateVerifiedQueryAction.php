<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\CreateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryCreatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryCreatingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryCreatingFailedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Support\ChecksSource;
use RefactorCircus\Dromedary\Domains\Source\Support\Source;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

/**
 * Create a verified query: a question and the query known to answer it.
 */
final class CreateVerifiedQueryAction extends Action
{
    public function __construct(
        private readonly ChecksSource $checks,
    ) {}

    protected function handle(Source $source, CreateVerifiedQueryData $data): VerifiedQueryModel
    {
        VerifiedQueryCreatingActionEvent::dispatch($source, $data);

        try {
            $result = DB::transaction(fn (): VerifiedQueryModel => $this->perform($source, $data));
        } catch (Throwable $exception) {
            VerifiedQueryCreatingFailedActionEvent::dispatch($exception, $source, $data);

            throw $exception;
        }

        VerifiedQueryCreatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(Source $source, CreateVerifiedQueryData $data): VerifiedQueryModel
    {
        $this->checks->readable($source->key, $data->query);

        return VerifiedQueryModel::query()->create([
            'source' => $source->key,
            'question' => $data->question,
            'query' => $data->query,
        ]);
    }
}
