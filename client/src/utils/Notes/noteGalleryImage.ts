import { resolveAuthedMediaUrl } from 'src/utils/gallery'

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i
const STORED_FILE = /\/userfiles\/\d+\/images\/\d+\/([0-9a-f-]{36})(?:_(?:list|preview)_thumbnail)?\.[a-z0-9]+$/i
const FILE_ENDPOINT = /\/gallery\/images\/(\d+)\/file$/
const IMG_SRC = /(<img\b[^>]*?\bsrc\s*=\s*)(["'])([^"']*)\2/gi

export function galleryImageKey (attribute: string | null, src: string): string | null {
  return normalizeKey(attribute) ?? keyFromSrc(src)
}

export function noteGalleryImageKeys (html: string): string[] {
  const parsed = new DOMParser().parseFromString(html, 'text/html')
  const keys: string[] = []
  const seen = new Set<string>()

  parsed.body.querySelectorAll('img').forEach((image) => {
    const key = galleryImageKey(image.getAttribute('data-gallery-id'), image.getAttribute('src') ?? '')
    if (!key || seen.has(key)) return
    seen.add(key)
    keys.push(key)
  })

  return keys
}

function normalizeKey (value: string | null): string | null {
  const text = value?.trim() ?? ''
  if (/^\d{1,20}$/.test(text)) return text
  if (UUID.test(text)) return text.toLowerCase()
  return null
}

function keyFromSrc (src: string): string | null {
  const path = pathname(src)
  const endpoint = path.match(FILE_ENDPOINT)
  if (endpoint?.[1]) return endpoint[1]

  const stored = path.match(STORED_FILE)
  if (stored?.[1] && UUID.test(stored[1])) return stored[1].toLowerCase()

  return null
}

export function signNoteGalleryImages (html: string): string {
  return html.replace(IMG_SRC, (match, prefix: string, quote: string, src: string) => {
    const plain = decodeHtmlAttr(src)
    const signed = resolveAuthedMediaUrl(plain)
    if (!signed || signed === plain) return match
    return `${prefix}${quote}${encodeHtmlAttr(signed)}${quote}`
  })
}

export function stripGalleryAccessToken (html: string): string {
  return html.replace(IMG_SRC, (match, prefix: string, quote: string, src: string) => {
    const plain = decodeHtmlAttr(src)
    const stored = unsignedGalleryUrl(plain)
    if (stored === plain) return match
    return `${prefix}${quote}${encodeHtmlAttr(stored)}${quote}`
  })
}

function unsignedGalleryUrl (url: string): string {
  if (!url.includes('/api/v1/gallery/') || !url.includes('access_token=')) return url

  try {
    const absolute = /^https?:\/\//i.test(url)
    const parsed = new URL(url, 'http://localhost')
    if (!parsed.searchParams.has('access_token')) return url
    parsed.searchParams.delete('access_token')
    if (!absolute) return `${parsed.pathname}${parsed.search}${parsed.hash}`
    return parsed.toString()
  } catch {
    return url
  }
}

function decodeHtmlAttr (value: string): string {
  return value
    .replace(/&quot;/g, '"')
    .replace(/&#39;/g, '\'')
    .replace(/&lt;/g, '<')
    .replace(/&gt;/g, '>')
    .replace(/&amp;/g, '&')
}

function encodeHtmlAttr (value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
}

function pathname (src: string): string {
  const trimmed = src.trim()
  if (!trimmed) return ''

  try {
    return new URL(trimmed, 'http://localhost').pathname
  } catch {
    return trimmed.split('?')[0].split('#')[0]
  }
}
