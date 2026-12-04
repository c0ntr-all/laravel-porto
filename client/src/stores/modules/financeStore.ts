import { defineStore } from 'pinia'
import { computed, reactive, ref } from 'vue'
import { financeApi } from 'src/api/requests/financeApi'
import {
  mapTransactionResponse,
  mapTransactionsResponse
} from 'src/api/mappers/Finance/transaction.mapper'
import {
  extractCursorFromResponse,
  handleApiError,
  handleApiSuccess,
  hasMoreFromResponse,
  upsertEntity
} from 'src/utils/jsonapi'
import { financeImportSummary, financeJsonlImportSummary } from 'src/utils/Finance/import'
import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { IFinanceTransaction, IFinanceTransactionPayload } from 'src/types'
import { StoreEntity } from 'src/types/store'

const PAGE_SIZE = 20

function mergeIds (current: string[], incoming: string[]): string[] {
  const seen = new Set(current)
  const next = [...current]

  incoming.forEach((id) => {
    if (seen.has(id)) return
    seen.add(id)
    next.push(id)
  })

  return next
}

export const useFinanceStore = defineStore('finance', () => {
  const transactions = reactive<StoreEntity<IFinanceTransaction>>({ byId: {}, allIds: [] })
  const listIds = ref<string[]>([])
  const cursor = ref<string | null>(null)
  const hasMore = ref(false)
  const isLoading = ref(false)
  const isLoadingMore = ref(false)
  const isSaving = ref(false)
  const isImporting = ref(false)
  const direction = ref<TransactionDirectionEnum | null>(null)

  const items = computed(() => listIds.value
    .map(id => transactions.byId[id])
    .filter((item): item is IFinanceTransaction => Boolean(item)))

  let requestId = 0

  function remember (transaction: IFinanceTransaction): void {
    upsertEntity(transactions, transaction)
  }

  function forget (id: string): void {
    delete transactions.byId[id]
    transactions.allIds = transactions.allIds.filter(item => item !== id)
    listIds.value = listIds.value.filter(item => item !== id)
  }

  async function load (append = false): Promise<void> {
    let token = requestId

    if (append) {
      if (!hasMore.value || isLoadingMore.value || isLoading.value || !cursor.value) return
      isLoadingMore.value = true
    } else {
      requestId += 1
      token = requestId
      isLoading.value = true
      isLoadingMore.value = false
      listIds.value = []
      cursor.value = null
      hasMore.value = false
    }

    try {
      const response = await financeApi.list({
        cursor: append ? cursor.value : null,
        perPage: PAGE_SIZE,
        direction: direction.value
      })

      if (token !== requestId) return

      const mapped = mapTransactionsResponse(response)
      mapped.forEach(remember)
      const ids = mapped.map(item => item.id)
      listIds.value = append ? mergeIds(listIds.value, ids) : ids
      cursor.value = extractCursorFromResponse(response)
      hasMore.value = hasMoreFromResponse(response)
    } catch (error) {
      if (token !== requestId) return
      handleApiError(error)
    } finally {
      if (token === requestId) {
        isLoading.value = false
        isLoadingMore.value = false
      }
    }
  }

  function setDirection (value: TransactionDirectionEnum | null): void {
    direction.value = value
  }

  async function fetchTransaction (id: string): Promise<IFinanceTransaction | null> {
    try {
      const response = await financeApi.get(id)
      const transaction = mapTransactionResponse(response)
      remember(transaction)
      return transaction
    } catch (error) {
      handleApiError(error)
      return null
    }
  }

  async function createTransaction (payload: IFinanceTransactionPayload): Promise<boolean> {
    if (isSaving.value) return false

    isSaving.value = true
    try {
      const response = await financeApi.create(payload)
      handleApiSuccess(response)
      await load()
      return true
    } catch (error) {
      handleApiError(error)
      return false
    } finally {
      isSaving.value = false
    }
  }

  async function updateTransaction (id: string, payload: IFinanceTransactionPayload): Promise<boolean> {
    if (isSaving.value) return false

    isSaving.value = true
    try {
      const response = await financeApi.update(id, payload)
      handleApiSuccess(response)
      await load()
      return true
    } catch (error) {
      handleApiError(error)
      return false
    } finally {
      isSaving.value = false
    }
  }

  async function importExpenses (file: File): Promise<boolean> {
    if (isImporting.value) return false

    isImporting.value = true
    try {
      const result = await financeApi.importExpenses(file)
      handleApiSuccess({ meta: { message: financeImportSummary(result) } })
      await load()
      return true
    } finally {
      isImporting.value = false
    }
  }

  async function importJsonl (file: File): Promise<boolean> {
    if (isImporting.value) return false

    isImporting.value = true
    try {
      const result = await financeApi.importJsonl(file)
      handleApiSuccess({ meta: { message: financeJsonlImportSummary(result) } })
      await load()
      return true
    } finally {
      isImporting.value = false
    }
  }

  async function deleteTransaction (id: string): Promise<boolean> {
    try {
      const response = await financeApi.remove(id)
      handleApiSuccess(response)
      forget(id)
      return true
    } catch (error) {
      handleApiError(error)
      return false
    }
  }

  return {
    transactions,
    listIds,
    cursor,
    hasMore,
    isLoading,
    isLoadingMore,
    isSaving,
    isImporting,
    direction,
    items,
    load,
    setDirection,
    fetchTransaction,
    createTransaction,
    updateTransaction,
    importExpenses,
    importJsonl,
    deleteTransaction
  }
})
