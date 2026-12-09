<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Console\Commands;

use Illuminate\Console\Command;

class DromedaryCommand extends Command
{
    /**
     * The command signature.
     */
    protected $signature = 'dromedary:placeholder';

    /**
     * The command description.
     */
    protected $description = 'Placeholder Artisan command shipped by the package dromedary.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->line('Dromedary placeholder command executed.');

        return self::SUCCESS;
    }
}
