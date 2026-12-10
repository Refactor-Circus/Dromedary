<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Chart\Actions\SaveChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class SaveChartRequest extends Request
{
    private ?ChartModel $resolvedChart = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('save', $this->chart());
    }

    public function persist(): JsonResponse
    {
        return (new ChartResource(app(SaveChartAction::class)->execute($this->chart(), $this->user())))->response();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->route('chart'))->firstOrFail();
    }
}
