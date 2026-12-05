import { defineStore } from 'pinia'
import { ref } from 'vue'
import { historyApi } from 'src/api/requests/historyApi'
import { mapHistoryPage, mapHistoryResponse, mapHistoryStats } from 'src/api/mappers/Music/history.mapper'
import { handleApiError } from 'src/utils/jsonapi'
import { IHistoryItem, IHistoryPage, IHistoryStats } from 'src/types'

const emptyPage = (): IHistoryPage => ({
  currentPage: 1,
  lastPage: 1,
  perPage: 50,
  total: 0
})

const emptyStats = (): IHistoryStats => ({
  total: 0,
  perDay: 0,
  days: 0,
  unit: 'year',
  points: []
})

export const useMusicHistoryStore = defineStore('musicHistory', () => {
  const items = ref<IHistoryItem[]>([])
  const page = ref<IHistoryPage>(emptyPage())
  const stats = ref<IHistoryStats>(emptyStats())
  const isLoading = ref(false)
  const isPageLoading = ref(false)
  const isStatsLoading = ref(false)

  let requestId = 0

  async function getHistory(nextPage = 1): Promise<void> {
    requestId += 1
    const currentRequestId = requestId
    const pageNumber = Math.max(1, nextPage)
    isLoading.value = items.value.length === 0
    isPageLoading.value = true

    try {
      const response = await historyApi.listHistory({ page: pageNumber })

      if (currentRequestId !== requestId) {
        return
      }

      const mapped = mapHistoryResponse(response)
      items.value = mapped
      page.value = mapHistoryPage(response, mapped.length)
    } catch (error) {
      if (currentRequestId !== requestId) {
        return
      }
      handleApiError(error)
    } finally {
      if (currentRequestId === requestId) {
        isLoading.value = false
        isPageLoading.value = false
      }
    }
  }

  async function getStats(): Promise<void> {
    isStatsLoading.value = true

    try {
      const response = await historyApi.getHistoryStats()
      stats.value = mapHistoryStats(response)
    } catch (error) {
      handleApiError(error)
    } finally {
      isStatsLoading.value = false
    }
  }

  return {
    items,
    page,
    stats,
    isLoading,
    isPageLoading,
    isStatsLoading,
    getHistory,
    getStats
  }
})
