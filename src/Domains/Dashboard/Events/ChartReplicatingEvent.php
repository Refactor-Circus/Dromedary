<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ChartModel `replicating` Eloquent event.
 */
final class ChartReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ChartModel $chart) {}

    public function model(): Model
    {
        return $this->chart;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
