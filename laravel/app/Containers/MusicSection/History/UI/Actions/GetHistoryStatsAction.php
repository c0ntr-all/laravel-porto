<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\UI\Actions;

use App\Containers\MusicSection\History\Tasks\SummarizeHistoryTask;
use App\Containers\MusicSection\History\UI\API\Requests\StatsRequest;
use App\Containers\MusicSection\History\UI\API\Transformers\HistoryStatsTransformer;
use App\Ship\Parents\Actions\BaseAction;
use Illuminate\Http\JsonResponse;

class GetHistoryStatsAction extends BaseAction
{
    public function __construct(
        private readonly SummarizeHistoryTask $summarizeHistoryTask,
    ) {
    }

    public function asController(StatsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $stats = $this->summarizeHistoryTask->run(
            (int) auth()->id(),
            $validated['from'] ?? null,
            $validated['to'] ?? null,
        );

        return fractal($stats, new HistoryStatsTransformer())
            ->withResourceName('history-stats')
            ->respond(200, [], JSON_PRETTY_PRINT);
    }
}
