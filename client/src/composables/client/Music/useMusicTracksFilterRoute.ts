import { watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMusicCatalogStore } from 'src/stores/modules/musicCatalogStore'
import {
  areLocationQueriesEqual,
  areTracksFiltersEqual,
  createEmptyTracksFilter,
  hasMusicFilterQuery,
  parseTracksFilterFromQuery,
  serializeTracksFilterToQuery,
  stripMusicFilterQuery,
  type MusicTracksFilterQuery
} from 'src/utils/Music/filter.url'

function readCatalogFilter (
  catalog: ReturnType<typeof useMusicCatalogStore>
): MusicTracksFilterQuery {
  return {
    name: catalog.trackListName,
    tags: [...catalog.trackListTags],
    tagsMatch: catalog.trackListTagsMatch,
    tagsNested: catalog.trackListTagsNested,
    rates: [...catalog.trackListRates],
    sortField: catalog.trackListSortField,
    sortDesc: catalog.trackListSortDesc
  }
}

export function useMusicTracksFilterRoute () {
  const route = useRoute()
  const router = useRouter()
  const catalog = useMusicCatalogStore()
  let suppressRouteWatch = false
  let suppressCatalogWatch = false

  function parseFromRoute (): MusicTracksFilterQuery {
    return hasMusicFilterQuery(route.query)
      ? parseTracksFilterFromQuery(route.query)
      : createEmptyTracksFilter()
  }

  async function syncToRoute (filter: MusicTracksFilterQuery): Promise<void> {
    const nextQuery = {
      ...stripMusicFilterQuery(route.query),
      ...serializeTracksFilterToQuery(filter)
    }

    if (areLocationQueriesEqual(route.query, nextQuery)) {
      return
    }

    suppressRouteWatch = true

    try {
      await router.replace({ query: nextQuery })
    } finally {
      suppressRouteWatch = false
    }
  }

  async function applyFilter (
    filter: MusicTracksFilterQuery,
    options: { syncRoute?: boolean } = {}
  ): Promise<void> {
    const { syncRoute = true } = options

    suppressCatalogWatch = true

    try {
      await catalog.getTracks({
        name: filter.name,
        tags: filter.tags,
        tagsMatch: filter.tagsMatch,
        tagsNested: filter.tagsNested,
        rates: filter.rates,
        sortField: filter.sortField,
        sortDesc: filter.sortDesc
      })
    } finally {
      suppressCatalogWatch = false
    }

    if (syncRoute) {
      await syncToRoute(readCatalogFilter(catalog))
    }
  }

  async function applyFromRoute (): Promise<void> {
    const nextFilter = parseFromRoute()

    if (areTracksFiltersEqual(nextFilter, readCatalogFilter(catalog))) {
      return
    }

    await applyFilter(nextFilter, { syncRoute: false })
  }

  async function initialize (): Promise<MusicTracksFilterQuery> {
    const fromRoute = parseFromRoute()
    await applyFilter(fromRoute, { syncRoute: false })
    return fromRoute
  }

  watch(
    () => route.query,
    () => {
      if (suppressRouteWatch) {
        return
      }

      void applyFromRoute()
    }
  )

  watch(
    () => readCatalogFilter(catalog),
    (filter) => {
      if (suppressCatalogWatch) {
        return
      }

      void syncToRoute(filter)
    },
    { deep: true }
  )

  return {
    initialize,
    applyFilter,
    parseFromRoute,
    syncToRoute
  }
}
