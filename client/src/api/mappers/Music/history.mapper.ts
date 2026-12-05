import { IHistoryItem, IHistoryPage, IHistoryStats, IJsonApiResponse } from 'src/types'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { asRecord, asRecords } from 'src/api/mappers/Music/helpers'
import { normalizeTrack } from 'src/api/mappers/Music/track.mapper'

export function normalizeHistoryItem(raw: Record<string, unknown>): IHistoryItem {
  const trackRaw = asRecord(raw.track) ?? asRecords(raw.track)[0] ?? null

  const progressRaw = raw.progress
  const progress = progressRaw == null || progressRaw === ''
    ? null
    : Math.round(Number(progressRaw) * 100) / 100

  return {
    id: String(raw.id),
    track_id: String(raw.track_id ?? ''),
    progress: progress != null && Number.isFinite(progress) ? progress : null,
    created_at: raw.created_at ? String(raw.created_at) : null,
    track: trackRaw ? normalizeTrack(trackRaw) : null
  }
}

export function mapHistoryResponse(response: IJsonApiResponse): IHistoryItem[] {
  return mapResponse(response).map(normalizeHistoryItem)
}

export function mapHistoryPage(response: IJsonApiResponse, itemCount: number): IHistoryPage {
  const meta = asRecord(response.meta) ?? {}
  const pagination = asRecord(meta.pagination) ?? meta

  return {
    currentPage: asNumber(pagination.current_page, 1),
    lastPage: asNumber(pagination.last_page ?? pagination.total_pages, 1),
    perPage: asNumber(pagination.per_page, 50),
    total: asNumber(pagination.total, itemCount)
  }
}

export function mapHistoryStats(response: IJsonApiResponse): IHistoryStats {
  const resource = asRecord(response.data)
  const attributes = asRecord(resource?.attributes) ?? {}

  return {
    total: asNumber(attributes.total, 0),
    perDay: asNumber(attributes.per_day, 0),
    days: asNumber(attributes.days, 0),
    unit: typeof attributes.unit === 'string' ? attributes.unit : 'year',
    points: mapPoints(attributes.points),
    artistsTotal: asNumber(attributes.artists_total, 0),
    artistPoints: mapPoints(attributes.artists_points),
    albumsTotal: asNumber(attributes.albums_total, 0),
    albumPoints: mapPoints(attributes.albums_points),
    tracksTotal: asNumber(attributes.tracks_total, 0),
    trackPoints: mapPoints(attributes.tracks_points)
  }
}

function mapPoints(value: unknown): Array<{ label: string, value: number }> {
  if (!Array.isArray(value)) {
    return []
  }

  return value.flatMap(point => {
    const row = asRecord(point)
    if (!row || row.label == null) {
      return []
    }

    return [{
      label: String(row.label),
      value: asNumber(row.value, 0)
    }]
  })
}

function asNumber(value: unknown, fallback: number): number {
  const number = Number(value)
  return Number.isFinite(number) ? number : fallback
}
