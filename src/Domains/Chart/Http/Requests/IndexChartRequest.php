<?php

declare(strict_types=1);

namespace RefactorCircus\Dromedary\Domains\Chart\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Dromedary\Domains\Chart\Actions\ListChartsAction;
use RefactorCircus\Dromedary\Domains\Chart\Data\ListChartsData;
use RefactorCircus\Dromedary\Domains\Chart\Models\ChartModel;
use RefactorCircus\Dromedary\Domains\Chart\Resources\ChartResource;
use RefactorCircus\Dromedary\Http\Requests\Request;

final class IndexChartRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ChartModel::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ListChartsData::rules();
    }

    /**
     * The saved charts of the sources the caller may query.
     */
    public function persist(): JsonResponse
    {
        return ChartResource::collection(app(ListChartsAction::class)->execute(ListChartsData::fromValidated($this->validated()), $this->queryableSources()))->response();
    }
}
