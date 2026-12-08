import { api } from 'src/boot/axios'
import { IJsonApiResponse } from 'src/types'

export const gameAchievementApi = {
  async getAchievements(gameId: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/games/${gameId}/achievements`)

    return response.data
  },

  async getPlayerAchievements(gameId: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/games/${gameId}/player-achievements`)

    return response.data
  },

  async importPlayerAchievements(gameId: string): Promise<IJsonApiResponse> {
    const response = await api.post(`v1/games/${gameId}/player-achievements/import`)

    return response.data
  }
}
