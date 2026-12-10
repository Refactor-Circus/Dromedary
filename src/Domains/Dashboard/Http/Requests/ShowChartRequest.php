<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Dashboard\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Dashboard\Actions\ShowChartAction;
use RefactorCircus\Dromedary\Domains\Dashboard\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Dashboard\Resources\ChartResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class ShowChartRequest extends Request
{
    private ?ChartModel $resolvedChart = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('view', $this->chart());
    }

    public function persist(): JsonResponse
    {
        return (new ChartResource(app(ShowChartAction::class)->execute($this->chart())))->response();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->route('chart'))->firstOrFail();
    }
}
