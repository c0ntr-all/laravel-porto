import { api } from 'src/boot/axios'
import { IHistoryListQuery, IJsonApiResponse } from 'src/types'

export const HISTORY_PAGE_SIZE = 50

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

  async getHistoryStats(): Promise<IJsonApiResponse> {
    const response = await api.get('v1/music/history/stats')

    return response.data
  }
}
