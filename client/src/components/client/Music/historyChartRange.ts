import { date } from 'quasar'
import { LocationQuery } from 'vue-router'

export type HistoryRangePreset = '7d' | '30d' | '90d' | '180d' | '1y' | 'all' | 'custom'

export interface HistoryChartRange {
  preset: HistoryRangePreset
  from: string
  to: string
}

export const HISTORY_RANGE_PRESETS: Array<{
  id: Exclude<HistoryRangePreset, 'custom'>
  label: string
  days: number | null
}> = [
  { id: '7d', label: 'Last 7 days', days: 7 },
  { id: '30d', label: 'Last 30 days', days: 30 },
  { id: '90d', label: 'Last 90 days', days: 90 },
  { id: '180d', label: 'Last 180 days', days: 180 },
  { id: '1y', label: 'Last year', days: 365 },
  { id: 'all', label: 'All time', days: null }
]

export function presetDates (days: number): { from: string, to: string } {
  const today = new Date()
  const start = date.subtractFromDate(today, { days: days - 1 })

  return {
    from: date.formatDate(start, 'YYYY-MM-DD'),
    to: date.formatDate(today, 'YYYY-MM-DD')
  }
}

export function formatHistoryRange (from: string, to: string): string {
  const start = date.extractDate(from, 'YYYY-MM-DD')
  const end = date.extractDate(to, 'YYYY-MM-DD')

  return `${date.formatDate(start, 'D MMM YYYY')} – ${date.formatDate(end, 'D MMM YYYY')}`
}

export function historyRangeFromQuery (query: LocationQuery): HistoryChartRange {
  const range = queryValue(query.range)
  const preset = HISTORY_RANGE_PRESETS.find(item => item.id === range)

  if (preset?.days) {
    return { preset: preset.id, ...presetDates(preset.days) }
  }

  const from = queryValue(query.from)
  const to = queryValue(query.to)
  if (from && to && from <= to) {
    return { preset: 'custom', from, to }
  }

  return { preset: 'all', from: '', to: '' }
}

export function historyRangeSearch (range: HistoryChartRange): Record<string, string> {
  if (range.preset === 'custom') {
    return { from: range.from, to: range.to }
  }

  if (range.preset !== 'all') {
    return { range: range.preset }
  }

  return {}
}

function queryValue (value: LocationQuery[string]): string {
  const raw = Array.isArray(value) ? value[0] : value
  return typeof raw === 'string' ? raw : ''
}
