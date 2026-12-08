import { ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import type { SidebarMenuItem } from 'src/composables/useSidebarMenu'
import { isSidebarGroupActive, sidebarGroupKey } from 'src/utils/sidebarNav'

const STORAGE_KEY = 'home-portal.sidebar.expanded'

function readSaved(): Record<string, boolean> {
  if (typeof window === 'undefined') {
    return {}
  }

  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (!raw) {
      return {}
    }

    const parsed = JSON.parse(raw) as Record<string, unknown>
    const next: Record<string, boolean> = {}

    for (const [key, value] of Object.entries(parsed)) {
      next[key] = Boolean(value)
    }

    return next
  } catch {
    return {}
  }
}

function writeSaved(state: Record<string, boolean>): void {
  if (typeof window === 'undefined') {
    return
  }

  localStorage.setItem(STORAGE_KEY, JSON.stringify(state))
}

export function useSidebarExpanded(items: () => SidebarMenuItem[]) {
  const route = useRoute()
  const saved = ref<Record<string, boolean>>(readSaved())

  function isExpanded(item: SidebarMenuItem): boolean {
    if (isSidebarGroupActive(item, route)) {
      return true
    }

    return saved.value[sidebarGroupKey(item)] ?? false
  }

  function setExpanded(item: SidebarMenuItem, expanded: boolean): void {
    if (!expanded && isSidebarGroupActive(item, route)) {
      return
    }

    const key = sidebarGroupKey(item)
    saved.value = {
      ...saved.value,
      [key]: expanded
    }
    writeSaved(saved.value)
  }

  watch(
    () => route.fullPath,
    () => {
      let next = saved.value
      let changed = false

      for (const item of items()) {
        if (!item.children.length) {
          continue
        }

        if (isSidebarGroupActive(item, route)) {
          const key = sidebarGroupKey(item)
          if (!next[key]) {
            next = { ...next, [key]: true }
            changed = true
          }
        }
      }

      if (changed) {
        saved.value = next
        writeSaved(next)
      }
    },
    { immediate: true }
  )

  return {
    isExpanded,
    setExpanded,
    isSidebarGroupActive: (item: SidebarMenuItem) => isSidebarGroupActive(item, route)
  }
}
