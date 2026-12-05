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
            'artists_total' => $stats->artistsTotal,
            'artists_points' => $stats->artistPoints,
            'albums_total' => $stats->albumsTotal,
            'albums_points' => $stats->albumPoints,
            'tracks_total' => $stats->tracksTotal,
            'tracks_points' => $stats->trackPoints,
        ];
    }
}
