import { date } from 'quasar'
import { IHistoryItem } from 'src/types'

export interface IHistoryDayGroup {
  day: string
  label: string
  items: IHistoryItem[]
}

function historyDayKey (createdAt: string | null): string {
  const dateValue = parseHistoryDate(createdAt)
  if (!dateValue) {
    return ''
  }

  return date.formatDate(dateValue, 'YYYY-MM-DD')
}

export function formatHistoryDayLabel (dayKey: string): string {
  if (!dayKey) {
    return 'Unknown date'
  }

  const parsed = date.extractDate(dayKey, 'YYYY-MM-DD')
  if (!parsed || Number.isNaN(parsed.getTime())) {
    return dayKey
  }

  const today = date.formatDate(new Date(), 'YYYY-MM-DD')
  const yesterdayDate = new Date()
  yesterdayDate.setDate(yesterdayDate.getDate() - 1)
  const yesterday = date.formatDate(yesterdayDate, 'YYYY-MM-DD')

  if (dayKey === today) {
    return 'Today'
  }

  if (dayKey === yesterday) {
    return 'Yesterday'
  }

  const currentYear = date.formatDate(new Date(), 'YYYY')
  const year = date.formatDate(parsed, 'YYYY')
  const format = year === currentYear ? 'D MMMM' : 'D MMMM YYYY'

  return date.formatDate(parsed, format)
}

export function formatHistoryTime (createdAt: string | null): string {
  const parsed = parseHistoryDate(createdAt)
  if (!parsed) {
    return ''
  }

  return date.formatDate(parsed, 'HH:mm')
}

function parseHistoryDate (createdAt: string | null): Date | null {
  if (!createdAt) {
    return null
  }

  const trimmed = createdAt.trim()
  const utcLike = trimmed.includes('T')
    ? trimmed.replace(' ', 'T')
    : trimmed.replace(' ', 'T')
  const normalized = utcLike.endsWith('Z') ? utcLike : `${utcLike}Z`
  const parsed = new Date(normalized)
  if (!Number.isNaN(parsed.getTime())) {
    return new Date(parsed.getTime() + (3 * 60 * 60 * 1000))
  }

  const fallback = date.extractDate(trimmed, 'YYYY-MM-DD HH:mm:ss') ||
    date.extractDate(trimmed, 'YYYY-MM-DD HH:mm') ||
    date.extractDate(trimmed, 'YYYY-MM-DDTHH:mm:ss')
  if (!fallback || Number.isNaN(fallback.getTime())) {
    return null
  }

  return new Date(fallback.getTime() + (3 * 60 * 60 * 1000))
}

export function groupHistoryByDay (items: IHistoryItem[]): IHistoryDayGroup[] {
  const groups: IHistoryDayGroup[] = []
  const indexByDay = new Map<string, number>()

  for (const item of items) {
    const day = historyDayKey(item.created_at)
    const existing = indexByDay.get(day)

    if (existing === undefined) {
      indexByDay.set(day, groups.length)
      groups.push({
        day,
        label: formatHistoryDayLabel(day),
        items: [item]
      })
      continue
    }

    groups[existing]?.items.push(item)
  }

  return groups
}
