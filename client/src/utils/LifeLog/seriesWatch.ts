import { MovieTypeEnum } from 'src/enums/Movie/MovieTypeEnum'
import { IPost } from 'src/types'
import { ISeriesWatchProgress } from 'src/types/LifeLog/watch'

function formatStoppedAtTime (value: string): string {
  if (value.length === 8) {
    return value.slice(0, 5)
  }

  return value
}

function normalizeStoppedAt (value: unknown): string | null {
  if (typeof value !== 'string') {
    return null
  }

  const trimmed = value.trim()
  if (!trimmed || trimmed === '00:00:00') {
    return null
  }

  return trimmed
}

export function emptySeriesWatchProgress (): ISeriesWatchProgress {
  return {
    season: 1,
    episode_from: 1,
    episode_to: 1,
    stopped_at: null,
    episode_ids: []
  }
}

export function emptyMovieWatchProgress (): ISeriesWatchProgress {
  return {
    stopped_at: null
  }
}

export function normalizeSeriesWatchProgress (value: unknown): ISeriesWatchProgress | null {
  if (!value || typeof value !== 'object') {
    return null
  }

  const raw = value as Record<string, unknown>
  const season = Number(raw.season)
  const episodeFrom = Number(raw.episode_from)
  const episodeTo = Number(raw.episode_to)

  if (
    !Number.isFinite(season) ||
    season < 1 ||
    !Number.isFinite(episodeFrom) ||
    episodeFrom < 1 ||
    !Number.isFinite(episodeTo) ||
    episodeTo < episodeFrom
  ) {
    return null
  }

  const stoppedAt = normalizeStoppedAt(raw.stopped_at)

  const episodeIds = Array.isArray(raw.episode_ids)
    ? raw.episode_ids.map(id => String(id)).filter(Boolean)
    : undefined

  return {
    season,
    episode_from: episodeFrom,
    episode_to: episodeTo,
    stopped_at: stoppedAt,
    ...(episodeIds?.length ? { episode_ids: episodeIds } : {})
  }
}

export function normalizeMovieWatchProgress (value: unknown): ISeriesWatchProgress | null {
  if (!value || typeof value !== 'object') {
    return null
  }

  const raw = value as Record<string, unknown>
  const stoppedAt = normalizeStoppedAt(raw.stopped_at)

  if (!stoppedAt) {
    return null
  }

  return {
    stopped_at: stoppedAt
  }
}

export function normalizeWatchProgress (value: unknown): ISeriesWatchProgress | null {
  return normalizeSeriesWatchProgress(value) ?? normalizeMovieWatchProgress(value)
}

export function serializeSeriesWatchProgress (
  watch: ISeriesWatchProgress | null | undefined
): ISeriesWatchProgress | undefined {
  const series = normalizeSeriesWatchProgress(watch)
  if (series) {
    const payload: ISeriesWatchProgress = {
      season: series.season,
      episode_from: series.episode_from,
      episode_to: series.episode_to
    }

    if (series.stopped_at) {
      payload.stopped_at = series.stopped_at
    }

    return payload
  }

  const movieOnly = normalizeMovieWatchProgress(watch)
  if (movieOnly?.stopped_at) {
    return {
      stopped_at: movieOnly.stopped_at
    }
  }

  return undefined
}

export function isSeriesWatchPost (post: IPost): boolean {
  return post.movie?.type === MovieTypeEnum.TV_SERIES
}

export function formatStoppedAtLabel (stoppedAt: string | null | undefined): string {
  const normalized = normalizeStoppedAt(stoppedAt)
  if (!normalized) {
    return ''
  }

  return `останов на ${formatStoppedAtTime(normalized)}`
}

export function formatSeriesWatchProgress (watch: ISeriesWatchProgress | null | undefined): string {
  const normalized = normalizeSeriesWatchProgress(watch)
  if (!normalized) {
    return ''
  }

  const episodes = normalized.episode_from === normalized.episode_to
    ? `эпизод ${normalized.episode_from}`
    : `эпизоды ${normalized.episode_from}–${normalized.episode_to}`

  let text = `Сезон ${normalized.season}, ${episodes}`

  const stoppedLabel = formatStoppedAtLabel(normalized.stopped_at)
  if (stoppedLabel) {
    text += ` · ${stoppedLabel}`
  }

  return text
}

export function isSeriesWatchValid (
  watch: ISeriesWatchProgress | null | undefined,
  options?: { requireEpisodeSelection?: boolean }
): boolean {
  if (!normalizeSeriesWatchProgress(watch)) {
    return false
  }

  if (options?.requireEpisodeSelection) {
    const ids = watch?.episode_ids
    return Array.isArray(ids) && ids.length > 0
  }

  return true
}

export function isStoppedAtValid (value: string | null | undefined): boolean {
  const raw = String(value ?? '').trim()
  if (!raw) {
    return true
  }

  return /^\d{1,2}:\d{2}(:\d{2})?$/.test(raw)
}
