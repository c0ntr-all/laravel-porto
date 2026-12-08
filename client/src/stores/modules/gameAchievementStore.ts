import { AxiosError } from 'axios'
import { defineStore } from 'pinia'
import { ref } from 'vue'
import { mapGameAchievementsResponse, mapPlayerAchievementProgress } from 'src/api/mappers/Game/achievement.mapper'
import { gameAchievementApi } from 'src/api/requests/gameAchievementApi'
import { IGameAchievement, IPlayerAchievementProgress } from 'src/types/Game'
import { isRequestCanceled } from 'src/utils/apiNotify'
import { notifyGameApiError } from 'src/utils/game'

function withPlayerProgress(
  achievements: IGameAchievement[],
  progress: IPlayerAchievementProgress[]
): IGameAchievement[] {
  const byAchievement = new Map(progress.map(item => [item.achievement_id, item]))

  return achievements.map(item => {
    const player = byAchievement.get(item.id)

    if (!player) {
      return item
    }

    return {
      ...item,
      achieved: player.achieved,
      unlock_time: player.unlock_time,
      stat_value: player.stat_value,
      progress_known: true
    }
  })
}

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
      let progress: IPlayerAchievementProgress[] = []

      try {
        progress = mapPlayerAchievementProgress(await gameAchievementApi.getPlayerAchievements(gameId))
      } catch (error) {
        const status = error instanceof AxiosError ? error.response?.status : undefined

        if (!isRequestCanceled(error) && status !== 401 && status !== 403) {
          notifyGameApiError(error)
        }
      }

      if (current !== requestId) {
        return
      }

      achievements.value = withPlayerProgress(mapGameAchievementsResponse(response), progress)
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
