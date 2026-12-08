import { AxiosError } from 'axios'
import { Notify } from 'quasar'
import { getAccessToken } from 'src/services/auth-session'
import { isRequestCanceled } from 'src/utils/apiNotify'
import { resolveMediaUrl } from 'src/utils/gallery'
import { pluralizeRu } from 'src/utils/movieLabels'

const STEAM_APP_ID = /\/app\/(\d+)/i

export const STEAM_ID64 = /^7656119\d{10}$/

export function isSteamId64(value: string): boolean {
  return STEAM_ID64.test(value.trim())
}

export function formatScreenshotCapturedAt(value?: string | null): string | null {
  const raw = value?.trim() ?? ''
  const match = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/.exec(raw)

  if (!match) {
    return null
  }

  const year = Number(match[1])
  const month = Number(match[2])
  const day = Number(match[3])
  const date = new Date(year, month - 1, day)

  if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
    return null
  }

  const label = new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric',
    month: 'short',
    year: 'numeric'
  }).format(date)

  if (!match[4]) {
    return label
  }

  return `${label}, ${match[4]}:${match[5]}`
}

export function resolveGameScreenshotUrl(path?: string | null): string {
  const url = resolveMediaUrl(path)

  if (!url || !url.includes('/api/v1/games/') || !url.includes('/screenshots/')) {
    return url
  }

  if (url.includes('access_token=')) {
    return url
  }

  const token = getAccessToken()
  if (!token) {
    return url
  }

  return `${url}${url.includes('?') ? '&' : '?'}access_token=${encodeURIComponent(token)}`
}

export function steamStoreUrl(steamId: number): string | null {
  if (!Number.isInteger(steamId) || steamId < 1) {
    return null
  }

  return `https://store.steampowered.com/app/${steamId}`
}

export function steamAchievementIconUrl(steamId: number | null, icon: string | null): string | null {
  const file = icon?.trim() ?? ''

  if (!file) {
    return null
  }

  if (/^https?:\/\//i.test(file)) {
    return file
  }

  if (steamId == null || !Number.isInteger(steamId) || steamId < 1) {
    return null
  }

  return `https://cdn.cloudflare.steamstatic.com/steamcommunity/public/images/apps/${steamId}/${file}`
}

export function achievementUnlockPercent(value: string | null): number {
  const parsed = Number(String(value ?? '').replace('%', '').trim())

  return Number.isFinite(parsed) ? parsed : -1
}

export function formatAchievementPercent(value: string | null): string {
  const trimmed = value?.trim() ?? ''

  if (!trimmed) {
    return ''
  }

  return trimmed.endsWith('%') ? trimmed : `${trimmed}%`
}

export function compareGameNames(left: { name: string, id: string }, right: { name: string, id: string }): number {
  const byName = left.name.localeCompare(right.name, 'ru', { sensitivity: 'base' })

  if (byName !== 0) {
    return byName
  }

  return left.id.localeCompare(right.id)
}

export function parseSteamId(value: string | number | null | undefined): number | null {
  if (typeof value === 'number') {
    return Number.isInteger(value) && value >= 1 ? value : null
  }

  const trimmed = String(value ?? '').trim()

  if (!trimmed) {
    return null
  }

  if (/^\d+$/.test(trimmed)) {
    const steamId = Number(trimmed)

    return steamId >= 1 ? steamId : null
  }

  try {
    const url = new URL(trimmed)
    const fromPath = url.pathname.match(STEAM_APP_ID)

    if (fromPath?.[1]) {
      return Number(fromPath[1])
    }
  } catch {
    // not a full URL; fall through to a loose path match
  }

  const loose = trimmed.match(STEAM_APP_ID)

  return loose?.[1] ? Number(loose[1]) : null
}

export function formatGameAirDate(value: string | null | undefined): string {
  const day = String(value ?? '').trim().slice(0, 10)

  if (!day) {
    return ''
  }

  const parsed = new Date(`${day}T00:00:00`)

  if (Number.isNaN(parsed.getTime())) {
    return day
  }

  return new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  }).format(parsed)
}

export function formatGamesCount(count: number): string {
  return `${count} ${pluralizeRu(count, ['игра', 'игры', 'игр'])}`
}

export function notifyGameApiError(error: unknown): void {
  if (isRequestCanceled(error)) {
    return
  }

  let message = 'Не удалось выполнить запрос'

  if (error instanceof AxiosError) {
    const data = error.response?.data as { message?: string } | undefined
    message = data?.message || error.message
  } else if (error instanceof Error) {
    message = error.message
  }

  Notify.create({
    type: 'negative',
    message
  })
}
