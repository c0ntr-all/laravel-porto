import { defineStore } from 'pinia'
import { ref } from 'vue'
import { gameScreenshotApi } from 'src/api/requests/gameScreenshotApi'
import { IGameScreenshot } from 'src/types/Game'
import { notifyGameApiError } from 'src/utils/game'

export const useGameScreenshotStore = defineStore('gameScreenshots', () => {
  const screenshots = ref<IGameScreenshot[]>([])
  const albumId = ref<string | null>(null)
  const loadedGameId = ref<string | null>(null)
  const activeGameId = ref<string | null>(null)
  const isLoading = ref(false)
  const loadFailed = ref(false)

  let requestId = 0

  async function getScreenshots(gameId: string): Promise<void> {
    requestId += 1
    const current = requestId
    activeGameId.value = gameId
    isLoading.value = true
    loadFailed.value = false

    if (loadedGameId.value !== gameId) {
      screenshots.value = []
      albumId.value = null
      loadedGameId.value = null
    }

    try {
      const response = await gameScreenshotApi.getScreenshots(gameId)

      if (current !== requestId) {
        return
      }

      screenshots.value = (response.data ?? []).map(item => ({
        name: String(item.name ?? ''),
        url: String(item.url ?? ''),
        thumb_url: String(item.thumb_url ?? item.url ?? ''),
        taken_at: item.taken_at ? String(item.taken_at) : null
      })).filter(item => item.url !== '')
      albumId.value = response.meta?.album_id ? String(response.meta.album_id) : null
      loadedGameId.value = gameId
    } catch (error) {
      if (current !== requestId) {
        return
      }

      loadFailed.value = true
      screenshots.value = []
      albumId.value = null
      notifyGameApiError(error)
    } finally {
      if (current === requestId) {
        isLoading.value = false
      }
    }
  }

  return {
    screenshots,
    albumId,
    loadedGameId,
    activeGameId,
    isLoading,
    loadFailed,
    getScreenshots
  }
})
