export function normalizeMusicPath (path: string | null | undefined): string {
  return (path ?? '')
    .trim()
    .replace(/\//g, '\\')
    .replace(/\\+$/, '')
    .toLowerCase()
}

export function musicPathsEqual (
  left: string | null | undefined,
  right: string | null | undefined
): boolean {
  return normalizeMusicPath(left) === normalizeMusicPath(right)
}

export function musicDirectoryName (path: string | null | undefined): string {
  const normalized = (path ?? '').trim().replace(/\//g, '\\').replace(/\\+$/, '')
  const index = normalized.lastIndexOf('\\')

  if (index < 0) {
    return ''
  }

  if (index <= 2) {
    return normalized.slice(0, 3)
  }

  return normalized.slice(0, index)
}

export function musicBaseName (path: string | null | undefined): string {
  const normalized = (path ?? '').trim().replace(/\//g, '\\').replace(/\\+$/, '')
  const index = normalized.lastIndexOf('\\')

  if (index < 0) {
    return normalized
  }

  return normalized.slice(index + 1)
}
