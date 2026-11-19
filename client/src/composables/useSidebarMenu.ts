import { computed } from 'vue'
import { useRouter, type RouteMeta, type RouteRecordName, type RouteRecordRaw } from 'vue-router'
import { SidebarSectionEnum } from 'src/enums/Navigation/SidebarSectionEnum'
import { useUserStore } from 'src/stores/modules/userStore'

export interface SidebarMenuItem {
  path: string
  name?: RouteRecordName | null
  meta?: RouteMeta
  children: SidebarMenuItem[]
}

function sidebarSection(route: RouteRecordRaw): SidebarSectionEnum | null {
  if (route.meta?.sidebar) {
    return route.meta.sidebar
  }

  if (route.meta?.menu) {
    return SidebarSectionEnum.Main
  }

  return null
}

function layoutChildren(routes: readonly RouteRecordRaw[]): RouteRecordRaw[] {
  const layout = routes.find(route => route.name === 'main') ?? routes[0]
  return layout?.children ?? []
}

function collectMenuChildren(route: RouteRecordRaw): SidebarMenuItem[] {
  const items: SidebarMenuItem[] = []

  const visit = (nodes: RouteRecordRaw[] | undefined) => {
    for (const node of nodes ?? []) {
      if (node.meta?.menu && node.name) {
        items.push({
          path: node.path,
          name: node.name,
          meta: node.meta,
          children: []
        })
      }

      if (node.children?.length) {
        visit(node.children)
      }
    }
  }

  visit(route.children)
  return items
}

function toSidebarItem(route: RouteRecordRaw): SidebarMenuItem {
  return {
    path: route.path,
    name: route.name,
    meta: route.meta,
    children: collectMenuChildren(route)
  }
}

export function useSidebarMenu() {
  const router = useRouter()
  const userStore = useUserStore()

  const itemsBySection = computed(() => {
    const sections: Record<SidebarSectionEnum, SidebarMenuItem[]> = {
      [SidebarSectionEnum.Main]: [],
      [SidebarSectionEnum.Admin]: []
    }

    for (const route of layoutChildren(router.options.routes)) {
      const section = sidebarSection(route)
      if (!section || !userStore.hasAccess(route.meta?.roles)) {
        continue
      }

      sections[section].push(toSidebarItem(route))
    }

    return sections
  })

  const menuItems = computed(() => itemsBySection.value[SidebarSectionEnum.Main])
  const adminItems = computed(() => itemsBySection.value[SidebarSectionEnum.Admin])

  return {
    menuItems,
    adminItems
  }
}
