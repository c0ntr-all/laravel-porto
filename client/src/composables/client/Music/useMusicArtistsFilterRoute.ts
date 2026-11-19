import { watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMusicCatalogStore } from 'src/stores/modules/musicCatalogStore'
import {
  areArtistsFiltersEqual,
  areLocationQueriesEqual,
  createEmptyArtistsFilter,
  hasMusicFilterQuery,
  parseArtistsFilterFromQuery,
  serializeArtistsFilterToQuery,
  stripMusicFilterQuery,
  type MusicArtistsFilterQuery
} from 'src/utils/Music/filter.url'

function readCatalogFilter (
  catalog: ReturnType<typeof useMusicCatalogStore>
): MusicArtistsFilterQuery {
  return {
    name: catalog.artistListName,
    tags: [...catalog.artistListTags],
    tagsMatch: catalog.artistListTagsMatch,
    tagsNested: catalog.artistListTagsNested
  }
}

export function useMusicArtistsFilterRoute () {
  const route = useRoute()
  const router = useRouter()
  const catalog = useMusicCatalogStore()
  let suppressRouteWatch = false
  let suppressCatalogWatch = false

  function parseFromRoute (): MusicArtistsFilterQuery {
    return hasMusicFilterQuery(route.query)
      ? parseArtistsFilterFromQuery(route.query)
      : createEmptyArtistsFilter()
  }

  async function syncToRoute (filter: MusicArtistsFilterQuery): Promise<void> {
    const nextQuery = {
      ...stripMusicFilterQuery(route.query),
      ...serializeArtistsFilterToQuery(filter)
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
    filter: MusicArtistsFilterQuery,
    options: { syncRoute?: boolean } = {}
  ): Promise<void> {
    const { syncRoute = true } = options

    suppressCatalogWatch = true

    try {
      await catalog.getArtists({
        name: filter.name,
        tags: filter.tags,
        tagsMatch: filter.tagsMatch,
        tagsNested: filter.tagsNested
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

    if (areArtistsFiltersEqual(nextFilter, readCatalogFilter(catalog))) {
      return
    }

    await applyFilter(nextFilter, { syncRoute: false })
  }

  async function initialize (): Promise<MusicArtistsFilterQuery> {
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
