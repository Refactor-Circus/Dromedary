<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Chart\Actions\UpdateChartAction;
use RefactorCircus\Dromedary\Domains\Chart\Data\UpdateChartData;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class UpdateChartRequest extends Request
{
    private ?ChartModel $resolvedChart = null;

    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('update', $this->chart());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return UpdateChartData::rules();
    }

    public function persist(): JsonResponse
    {
        return (new ChartResource(app(UpdateChartAction::class)->execute($this->chart(), UpdateChartData::fromValidated($this->validated()))))->response();
    }

    private function chart(): ChartModel
    {
        return $this->resolvedChart ??= ChartModel::query()->where('uuid', $this->route('chart'))->firstOrFail();
    }
}
