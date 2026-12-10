<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Chart\Actions\UnsaveChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class UnsaveChartRequest extends Request
{
    private ?ChartModel $resolvedChart = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('unsave', $this->chart());
    }

    public function persist(): JsonResponse
    {
        return (new ChartResource(app(UnsaveChartAction::class)->execute($this->chart())))->response();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->route('chart'))->firstOrFail();
    }
}
