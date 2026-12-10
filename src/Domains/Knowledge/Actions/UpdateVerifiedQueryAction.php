<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Knowledge\Actions;

use Illuminate\Support\Facades\DB;
use RefactorCircus\Dromedary\Domains\Knowledge\Data\UpdateVerifiedQueryData;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryUpdatedActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Events\VerifiedQueryUpdatingActionEvent;
use RefactorCircus\Dromedary\Domains\Knowledge\Models\VerifiedQueryModel;
use RefactorCircus\Dromedary\Domains\Knowledge\Support\ChecksSource;
use RefactorCircus\Keystone\Actions\Action;

/**
 * Change a verified query.
 */
final class UpdateVerifiedQueryAction extends Action
{
    public function __construct(
        private readonly ChecksSource $checks,
    ) {}

    protected function handle(VerifiedQueryModel $query, UpdateVerifiedQueryData $data): VerifiedQueryModel
    {
        VerifiedQueryUpdatingActionEvent::dispatch($query, $data);

        $result = DB::transaction(fn (): VerifiedQueryModel => $this->perform($query, $data));

        VerifiedQueryUpdatedActionEvent::dispatch($result);

        return $result;
    }

    private function perform(VerifiedQueryModel $query, UpdateVerifiedQueryData $data): VerifiedQueryModel
    {
        if (is_string($data->query)) {
            $this->checks->readable($query->source, $data->query);
            $query->query = $data->query;
        }

        if (is_string($data->question)) {
            $query->question = $data->question;
        }

        $query->save();

        return $query;
    }
}
