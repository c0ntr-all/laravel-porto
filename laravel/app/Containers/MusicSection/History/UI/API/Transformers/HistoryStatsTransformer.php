<?php declare(strict_types=1);

namespace App\Containers\MusicSection\History\UI\API\Transformers;

use App\Containers\MusicSection\History\Data\DTO\HistoryStats;
use League\Fractal\TransformerAbstract;

class HistoryStatsTransformer extends TransformerAbstract
{
    public function transform(HistoryStats $stats): array
    {
        return [
            'id' => 'current',
            'total' => $stats->total,
            'per_day' => $stats->perDay,
            'days' => $stats->days,
            'unit' => $stats->unit,
            'points' => $stats->points,
        ];
    }
}
