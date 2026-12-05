import { defineStore } from 'pinia'
import { reactive, ref } from 'vue'
import { historyApi } from 'src/api/requests/historyApi'
import { mapHistoryPage, mapHistoryResponse, mapHistoryStats } from 'src/api/mappers/Music/history.mapper'
import { mapArtistsResponse } from 'src/api/mappers/Music/artist.mapper'
import { mapAlbumsResponse } from 'src/api/mappers/Music/album.mapper'
import { mapTracksResponse } from 'src/api/mappers/Music/track.mapper'
import { handleApiError } from 'src/utils/jsonapi'
import { IJsonApiResponse } from 'src/types/jsonapi'
import { IAlbum, IArtist, IHistoryItem, IHistoryPage, IHistoryStats, ITrack } from 'src/types'

const emptyPage = (): IHistoryPage => ({
  currentPage: 1,
  lastPage: 1,
  perPage: 50,
  total: 0
})

const emptyStats = (): IHistoryStats => ({
  total: 0,
  perDay: 0,
  days: 0,
  unit: 'year',
  points: [],
  artistsTotal: 0,
  artistPoints: [],
  albumsTotal: 0,
  albumPoints: [],
  tracksTotal: 0,
  trackPoints: []
})

interface CatalogState<T> {
  items: T[]
  page: IHistoryPage
  isLoading: boolean
  loaded: boolean
  get: (nextPage?: number) => Promise<void>
}

function createCatalog<T> (
  load: (page: number) => Promise<IJsonApiResponse>,
  mapItems: (response: IJsonApiResponse) => T[]
): CatalogState<T> {
  const state = reactive({
    items: [] as T[],
    page: emptyPage(),
    isLoading: false,
    loaded: false,
    get: async () => undefined
  }) as CatalogState<T>
  let requestId = 0

  async function get (nextPage = 1): Promise<void> {
    requestId += 1
    const currentRequestId = requestId
    state.isLoading = true

    try {
      const response = await load(Math.max(1, nextPage))

      if (currentRequestId !== requestId) {
        return
      }

      const mapped = mapItems(response)
      state.items = mapped
      state.page = mapHistoryPage(response, mapped.length)
      state.loaded = true
    } catch (error) {
      if (currentRequestId !== requestId) {
        return
      }
      handleApiError(error)
    } finally {
      if (currentRequestId === requestId) {
        state.isLoading = false
      }
    }
  }

  state.get = get

  return state
}

export const useMusicHistoryStore = defineStore('musicHistory', () => {
  const items = ref<IHistoryItem[]>([])
  const page = ref<IHistoryPage>(emptyPage())
  const stats = ref<IHistoryStats>(emptyStats())
  const isLoading = ref(false)
  const isPageLoading = ref(false)
  const isStatsLoading = ref(false)
  const artists = createCatalog<IArtist>(
    pageNumber => historyApi.listHistoryArtists({ page: pageNumber }),
    mapArtistsResponse
  )
  const albums = createCatalog<IAlbum>(
    pageNumber => historyApi.listHistoryAlbums({ page: pageNumber }),
    mapAlbumsResponse
  )
  const tracks = createCatalog<ITrack>(
    pageNumber => historyApi.listHistoryTracks({ page: pageNumber }),
    mapTracksResponse
  )

  let requestId = 0

  async function getHistory(nextPage = 1): Promise<void> {
    requestId += 1
    const currentRequestId = requestId
    const pageNumber = Math.max(1, nextPage)
    isLoading.value = items.value.length === 0
    isPageLoading.value = true

    try {
      const response = await historyApi.listHistory({ page: pageNumber })

      if (currentRequestId !== requestId) {
        return
      }

      const mapped = mapHistoryResponse(response)
      items.value = mapped
      page.value = mapHistoryPage(response, mapped.length)
    } catch (error) {
      if (currentRequestId !== requestId) {
        return
      }
      handleApiError(error)
    } finally {
      if (currentRequestId === requestId) {
        isLoading.value = false
        isPageLoading.value = false
      }
    }
  }

  async function getStats(range?: { from: string, to: string }): Promise<void> {
    isStatsLoading.value = true

    try {
      const response = await historyApi.getHistoryStats(range)
      stats.value = mapHistoryStats(response)
    } catch (error) {
      handleApiError(error)
    } finally {
      isStatsLoading.value = false
    }
  }

  return {
    items,
    page,
    stats,
    isLoading,
    isPageLoading,
    isStatsLoading,
    artists,
    albums,
    tracks,
    getHistory,
    getStats
  }
})
