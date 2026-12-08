import { api } from 'src/boot/axios'
import { IJsonApiResponse } from 'src/types'

export const steamProfileApi = {
  async getProfile(): Promise<IJsonApiResponse> {
    const response = await api.get('v1/steam-user')

    return response.data
  },

  async saveSteamId(steamId: string): Promise<IJsonApiResponse> {
    const response = await api.post('v1/steam-user', { steam_id: steamId })

    return response.data
  },

  async importProfile(steamId: string): Promise<IJsonApiResponse> {
    const response = await api.post('v1/steam-user/import', { steam_id: steamId })

    return response.data
  }
}
