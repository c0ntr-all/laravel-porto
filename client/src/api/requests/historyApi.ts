import { api } from 'src/boot/axios'
import { IHistoryListQuery, IJsonApiResponse } from 'src/types'

export const HISTORY_PAGE_SIZE = 50
export const HISTORY_CATALOG_PAGE_SIZE = 24

export const historyApi = {
  async listHistory(query?: IHistoryListQuery): Promise<IJsonApiResponse> {
    const response = await api.get('v1/music/history', {
      params: {
        include: 'track',
        page: query?.page ?? 1,
        per_page: query?.perPage ?? HISTORY_PAGE_SIZE
      }
    })

    return response.data
  },

  async getHistoryStats(range?: { from: string, to: string }): Promise<IJsonApiResponse> {
    const response = await api.get('v1/music/history/stats', {
      params: range
    })

    return response.data
  },

  async listHistoryArtists(query?: IHistoryListQuery): Promise<IJsonApiResponse> {
    const response = await api.get('v1/music/history/artists', {
      params: {
        page: query?.page ?? 1,
        per_page: query?.perPage ?? HISTORY_CATALOG_PAGE_SIZE
      }
    })

    return response.data
  },

  async listHistoryAlbums(query?: IHistoryListQuery): Promise<IJsonApiResponse> {
    const response = await api.get('v1/music/history/albums', {
      params: {
        page: query?.page ?? 1,
        per_page: query?.perPage ?? HISTORY_CATALOG_PAGE_SIZE
      }
    })

    return response.data
  },

  async listHistoryTracks(query?: IHistoryListQuery): Promise<IJsonApiResponse> {
    const response = await api.get('v1/music/history/tracks', {
      params: {
        include: 'artists,album',
        page: query?.page ?? 1,
        per_page: query?.perPage ?? HISTORY_CATALOG_PAGE_SIZE
      }
    })

    return response.data
  }
}
