import { api } from 'src/boot/axios'
import { IJsonApiResponse } from 'src/types'

export const gameAchievementApi = {
  async getAchievements(gameId: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/games/${gameId}/achievements`)

    return response.data
  }
}
