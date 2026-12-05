import { ITrack } from './track'

export interface IHistoryItem {
  id: string
  track_id: string
  /** Listened share of the track at scrobble time, percent 0..100 rounded to hundredths. */
  progress?: number | null
  created_at: string | null
  track: ITrack | null
}

export interface IHistoryListQuery {
  page?: number
  perPage?: number
}

export interface IHistoryPage {
  currentPage: number
  lastPage: number
  perPage: number
  total: number
}

export interface IHistoryChartPoint {
  label: string
  value: number
}

export interface IHistoryStats {
  total: number
  perDay: number
  days: number
  unit: string
  points: IHistoryChartPoint[]
  artistsTotal: number
  artistPoints: IHistoryChartPoint[]
  albumsTotal: number
  albumPoints: IHistoryChartPoint[]
  tracksTotal: number
  trackPoints: IHistoryChartPoint[]
}
