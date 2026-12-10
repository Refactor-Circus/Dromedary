<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Conversation\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Dromedary\Domains\Conversation\Actions\DeleteConversationAction;
use RefactorCircus\Dromedary\Domains\Conversation\Models\ConversationModel;

final class PruneCommand extends Command
{
    protected $signature = 'dromedary:prune';

    protected $description = 'Delete conversations older than dromedary.retention_days; pinned charts are kept';

    public function handle(Repository $config, DeleteConversationAction $delete): int
    {
        $days = $config->get('dromedary.retention_days');

        if (! is_numeric($days) || (int) $days < 1) {
            $this->components->info('dromedary.retention_days is not set; nothing pruned.');

            return self::SUCCESS;
        }

        $pruned = 0;

        ConversationModel::query()
            ->where('updated_at', '<', now()->subDays((int) $days))
            ->orderBy('id')
            ->chunkById(100, function (Collection $conversations) use ($delete, &$pruned): void {
                foreach ($conversations as $conversation) {
                    $delete->execute($conversation);
                    $pruned++;
                }
            });

        $this->components->info("Pruned {$pruned} conversation(s).");

        return self::SUCCESS;
    }
}
