import type { INoteImageSize } from 'src/types'

export const IMAGE_SIZE_MIN = 1
export const IMAGE_SIZE_MAX = 9999

const PIXEL = /^\d{1,4}$/

export function parsePixel (value: string | number | null | undefined): number | null {
  if (typeof value === 'number') {
    if (!Number.isInteger(value) || value < IMAGE_SIZE_MIN || value > IMAGE_SIZE_MAX) return null
    return value
  }

  const text = (value ?? '').trim()
  if (!PIXEL.test(text)) return null
  const number = Number(text)
  if (number < IMAGE_SIZE_MIN || number > IMAGE_SIZE_MAX) return null
  return number
}

export function isNoteImageSize (value: unknown): value is INoteImageSize & { width: number, height: number } {
  if (!value || typeof value !== 'object') return false
  const size = value as INoteImageSize
  return typeof size.width === 'number' &&
    typeof size.height === 'number' &&
    parsePixel(size.width) === size.width &&
    parsePixel(size.height) === size.height
}

function displayed (image: HTMLImageElement, side: 'width' | 'height'): number | null {
  const rendered = side === 'width' ? image.getBoundingClientRect().width : image.getBoundingClientRect().height
  const natural = side === 'width' ? image.naturalWidth : image.naturalHeight
  const value = Math.round(rendered > 1 ? rendered : natural)
  if (!value) return null
  return Math.min(IMAGE_SIZE_MAX, Math.max(IMAGE_SIZE_MIN, value))
}

function explicit (image: HTMLImageElement, side: 'width' | 'height'): number | null {
  const styled = image.style.getPropertyValue(side).trim().replace(/px$/i, '')
  return parsePixel(image.getAttribute(side)) ?? parsePixel(styled)
}

export function readImageSize (element: HTMLElement): INoteImageSize {
  if (!(element instanceof HTMLImageElement)) return { width: null, height: null }

  return {
    width: explicit(element, 'width') ?? displayed(element, 'width'),
    height: explicit(element, 'height') ?? displayed(element, 'height')
  }
}

export function writeImageSize (element: HTMLElement, value: unknown): void {
  if (!(element instanceof HTMLImageElement) || !isNoteImageSize(value)) return

  element.setAttribute('width', String(value.width))
  element.setAttribute('height', String(value.height))
  element.style.setProperty('width', `${value.width}px`)
  element.style.setProperty('height', `${value.height}px`)
}
