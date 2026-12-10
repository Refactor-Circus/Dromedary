<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ChartModel `retrieved` Eloquent event.
 */
final class ChartRetrievedEvent implements ModelLifecycleEvent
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
        return 'retrieved';
    }
}
