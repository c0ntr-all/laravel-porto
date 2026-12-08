import type { RouteLocationNormalizedLoaded } from 'vue-router'
import type { SidebarMenuItem } from 'src/composables/useSidebarMenu'

function normalizePath(path: string): string {
  const normalized = path.startsWith('/') ? path : `/${path}`
  const trimmed = normalized.replace(/\/+$/, '')

  return trimmed || '/'
}

export function sidebarGroupKey(item: SidebarMenuItem): string {
  return String(item.name ?? item.path)
}

export function isSidebarGroupActive(
  item: SidebarMenuItem,
  route: RouteLocationNormalizedLoaded
): boolean {
  if (item.name && route.name === item.name) {
    return true
  }

  for (const child of item.children) {
    if (child.name && route.name === child.name) {
      return true
    }
  }

  if (!item.children.length) {
    return false
  }

  const base = normalizePath(item.path)
  const current = normalizePath(route.path)

  if (current === base) {
    return true
  }

  return current.startsWith(`${base}/`)
}
