import { defineStore } from 'pinia'
import { ref } from 'vue'
import { gameAchievementApi } from 'src/api/requests/gameAchievementApi'
import { mapGameAchievementsResponse } from 'src/api/mappers/Game/achievement.mapper'
import { IGameAchievement } from 'src/types/Game'
import { notifyGameApiError } from 'src/utils/game'

export const useGameAchievementStore = defineStore('gameAchievements', () => {
  const achievements = ref<IGameAchievement[]>([])
  const loadedGameId = ref<string | null>(null)
  const activeGameId = ref<string | null>(null)
  const isLoading = ref(false)
  const loadFailed = ref(false)

  let requestId = 0

  async function getAchievements(gameId: string): Promise<void> {
    requestId += 1
    const current = requestId
    activeGameId.value = gameId
    isLoading.value = true
    loadFailed.value = false

    if (loadedGameId.value !== gameId) {
      achievements.value = []
      loadedGameId.value = null
    }

    try {
      const response = await gameAchievementApi.getAchievements(gameId)

      if (current !== requestId) {
        return
      }

      achievements.value = mapGameAchievementsResponse(response)
      loadedGameId.value = gameId
    } catch (error) {
      if (current !== requestId) {
        return
      }

      loadFailed.value = true
      achievements.value = []
      notifyGameApiError(error)
    } finally {
      if (current === requestId) {
        isLoading.value = false
      }
    }
  }

  return {
    achievements,
    loadedGameId,
    activeGameId,
    isLoading,
    loadFailed,
    getAchievements
  }
})
