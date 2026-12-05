import { api } from 'src/boot/axios'
import { IJsonApiResponse } from 'src/types'
import { buildFilterForUrl } from 'src/utils/jsonapi'

export const ownedGameApi = {
  async getOwnedGames(query?: { gameId?: string }): Promise<IJsonApiResponse> {
    const filters = buildFilterForUrl({
      game_id: query?.gameId
    })
    const response = await api.get(filters ? `v1/owned-games?${filters}` : 'v1/owned-games')

    return response.data
  },

  async addOwnedGame(gameId: string): Promise<IJsonApiResponse> {
    const response = await api.post('v1/owned-games', {
      game_id: Number(gameId)
    })

    return response.data
  }
}
