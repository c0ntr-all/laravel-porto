<?php declare(strict_types=1);

namespace App\Containers\LifelogSection\Post\Data\ValueObjects;

use App\Ship\Parents\ValueObjects\ValueObject;
use InvalidArgumentException;

final class SeriesWatchProgress extends ValueObject
{
    public function __construct(
        public readonly ?int $season = null,
        public readonly ?int $episodeFrom = null,
        public readonly ?int $episodeTo = null,
        public readonly ?string $stoppedAt = null,
    ) {
        if ($this->hasSeriesProgress()) {
            if ($this->season === null || $this->season < 1) {
                throw new InvalidArgumentException('season must be >= 1.');
            }

            if ($this->episodeFrom === null || $this->episodeFrom < 1) {
                throw new InvalidArgumentException('episode_from must be >= 1.');
            }

            if ($this->episodeTo === null || $this->episodeTo < $this->episodeFrom) {
                throw new InvalidArgumentException('episode_to must be >= episode_from.');
            }
        } elseif ($this->stoppedAt === null) {
            throw new InvalidArgumentException('watch requires series progress or stopped_at.');
        }

        if ($this->stoppedAt !== null && !$this->isValidTime($this->stoppedAt)) {
            throw new InvalidArgumentException('stopped_at must be H:i or H:i:s.');
        }
    }

    public static function fromArray(array $data): static
    {
        $stoppedAt = $data['stopped_at'] ?? null;
        if ($stoppedAt === '') {
            $stoppedAt = null;
        }

        $hasSeason = array_key_exists('season', $data) && $data['season'] !== null && $data['season'] !== '';
        $hasEpisodeFrom = array_key_exists('episode_from', $data) && $data['episode_from'] !== null && $data['episode_from'] !== '';
        $hasEpisodeTo = array_key_exists('episode_to', $data) && $data['episode_to'] !== null && $data['episode_to'] !== '';

        return new self(
            season: $hasSeason ? (int) $data['season'] : null,
            episodeFrom: $hasEpisodeFrom ? (int) $data['episode_from'] : null,
            episodeTo: $hasEpisodeTo ? (int) $data['episode_to'] : null,
            stoppedAt: is_string($stoppedAt) ? self::normalizeTime($stoppedAt) : null,
        );
    }

    public function hasSeriesProgress(): bool
    {
        return $this->season !== null
            || $this->episodeFrom !== null
            || $this->episodeTo !== null;
    }

    public function toArray(): array
    {
        $data = [];

        if ($this->hasSeriesProgress()) {
            $data['season'] = $this->season;
            $data['episode_from'] = $this->episodeFrom;
            $data['episode_to'] = $this->episodeTo;
        }

        if ($this->stoppedAt !== null) {
            $data['stopped_at'] = $this->stoppedAt;
        }

        return $data;
    }

    private static function normalizeTime(string $time): string
    {
        $time = trim($time);

        if (preg_match('/^\d{1,2}:\d{2}$/', $time) === 1) {
            [$h, $m] = array_map('intval', explode(':', $time));

            return sprintf('%02d:%02d:00', $h, $m);
        }

        if (preg_match('/^\d{1,2}:\d{2}:\d{2}$/', $time) === 1) {
            [$h, $m, $s] = array_map('intval', explode(':', $time));

            return sprintf('%02d:%02d:%02d', $h, $m, $s);
        }

        throw new InvalidArgumentException('stopped_at must be H:i or H:i:s.');
    }

    private function isValidTime(string $time): bool
    {
        return preg_match('/^\d{2}:\d{2}:\d{2}$/', $time) === 1;
    }
}
