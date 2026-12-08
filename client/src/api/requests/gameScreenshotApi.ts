import { api } from 'src/boot/axios'
import { IJsonApiResponse } from 'src/types'

export interface IGameScreenshotResponse {
  data: Array<{
    name?: string
    url?: string
    thumb_url?: string
    taken_at?: string | null
  }>
  meta?: {
    album_id?: string | null
  }
}

export const gameScreenshotApi = {
  async getScreenshots(gameId: string): Promise<IGameScreenshotResponse> {
    const response = await api.get(`v1/games/${gameId}/screenshots`)

    return response.data
  },

  async createAlbum(gameId: string): Promise<IJsonApiResponse> {
    const response = await api.post(`v1/games/${gameId}/screenshots/album`)

    return response.data
  }
}
