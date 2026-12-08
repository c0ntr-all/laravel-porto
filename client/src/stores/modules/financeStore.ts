import { defineStore } from 'pinia'
import { computed, reactive, ref } from 'vue'
import { financeApi } from 'src/api/requests/financeApi'
import {
  mapDirectoryResponse,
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
import {
  IFinanceDirectoryItem,
  IFinanceSpendingAssignment,
  IFinanceSpendingCategory,
  IFinanceSummary,
  IFinanceTransaction,
  IFinanceTransactionListQuery,
  IFinanceTransactionPayload
} from 'src/types'
import { StoreEntity } from 'src/types/store'

const PAGE_SIZE = 20

export interface FinanceListFilters {
  direction: TransactionDirectionEnum | null
  correspondentIds: string[]
  operationTypeIds: string[]
  spendingCategoryIds: string[]
  dateFrom: string | null
  dateTo: string | null
}

function emptySummary (): IFinanceSummary {
  return {
    income: { amount: '0.00', count: 0 },
    expense: { amount: '0.00', count: 0 },
    transfer: { amount: '0.00', count: 0 },
    categories: []
  }
}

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
  const isSummaryLoading = ref(false)
  const isSaving = ref(false)
  const isImporting = ref(false)
  const summary = ref<IFinanceSummary>(emptySummary())
  const correspondents = ref<IFinanceDirectoryItem[]>([])
  const operationTypes = ref<IFinanceDirectoryItem[]>([])
  const spendingCategories = ref<IFinanceSpendingCategory[]>([])
  const listFilters = reactive<FinanceListFilters>({
    direction: null,
    correspondentIds: [],
    operationTypeIds: [],
    spendingCategoryIds: [],
    dateFrom: null,
    dateTo: null
  })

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

  function currentQuery (): IFinanceTransactionListQuery {
    return {
      perPage: PAGE_SIZE,
      direction: listFilters.direction,
      correspondentIds: [...listFilters.correspondentIds],
      operationTypeIds: [...listFilters.operationTypeIds],
      spendingCategoryIds: [...listFilters.spendingCategoryIds],
      dateFrom: listFilters.dateFrom,
      dateTo: listFilters.dateTo
    }
  }

  function applyFilters (next: FinanceListFilters): void {
    listFilters.direction = next.direction
    listFilters.correspondentIds = [...next.correspondentIds]
    listFilters.operationTypeIds = [...next.operationTypeIds]
    listFilters.spendingCategoryIds = [...next.spendingCategoryIds]
    listFilters.dateFrom = next.dateFrom
    listFilters.dateTo = next.dateTo
  }

  async function loadSummary (token: number): Promise<void> {
    isSummaryLoading.value = true

    try {
      const next = await financeApi.summary(currentQuery())
      if (token !== requestId) return
      summary.value = next
    } catch (error) {
      if (token !== requestId) return
      handleApiError(error)
    } finally {
      if (token === requestId) isSummaryLoading.value = false
    }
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
      void loadSummary(token)
    }

    try {
      const response = await financeApi.list({
        ...currentQuery(),
        cursor: append ? cursor.value : null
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

  async function loadDirectories (): Promise<void> {
    try {
      const [nextCorrespondents, nextOperationTypes, nextSpendingCategories] = await Promise.all([
        financeApi.listCorrespondents(),
        financeApi.listOperationTypes(),
        financeApi.listSpendingCategories()
      ])
      correspondents.value = nextCorrespondents
      operationTypes.value = nextOperationTypes
      spendingCategories.value = nextSpendingCategories
    } catch (error) {
      handleApiError(error)
    }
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

  async function saveNote (id: string, note: string | null): Promise<IFinanceTransaction | null> {
    if (isSaving.value) return null

    isSaving.value = true
    try {
      const response = await financeApi.updateNote(id, note)
      const transaction = mapTransactionResponse(response)
      remember(transaction)
      handleApiSuccess(response)
      return transaction
    } catch (error) {
      handleApiError(error)
      return null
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
      await Promise.all([load(), loadDirectories()])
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
      await Promise.all([load(), loadDirectories()])
      return true
    } finally {
      isImporting.value = false
    }
  }

  async function saveSpendingCategory (payload: { id?: string, name: string, icon: string }): Promise<boolean> {
    if (isSaving.value) return false

    isSaving.value = true
    try {
      const response = payload.id
        ? await financeApi.updateSpendingCategory(payload.id, payload)
        : await financeApi.createSpendingCategory(payload)
      handleApiSuccess(response)
      await loadDirectories()
      return true
    } catch (error) {
      handleApiError(error)
      return false
    } finally {
      isSaving.value = false
    }
  }

  async function deleteSpendingCategory (id: string): Promise<boolean> {
    try {
      const response = await financeApi.removeSpendingCategory(id)
      handleApiSuccess(response)
      spendingCategories.value = spendingCategories.value.filter(item => item.id !== id)
      await load()
      return true
    } catch (error) {
      handleApiError(error)
      return false
    }
  }

  async function assignSpendingCategory (
    payload: IFinanceSpendingAssignment
  ): Promise<IFinanceTransaction | null> {
    try {
      const response = await financeApi.assignSpendingCategory(payload)

      if (payload.spendableType === 'finance_transactions') {
        const transaction = mapTransactionResponse(response)
        remember(transaction)
        void loadSummary(requestId)
        return transaction
      }

      const [correspondent] = mapDirectoryResponse(response)
      if (correspondent) {
        correspondents.value = correspondents.value.map(item => (
          item.id === correspondent.id ? correspondent : item
        ))
      }
      await load()
      return null
    } catch (error) {
      handleApiError(error)
      return null
    }
  }

  async function deleteTransaction (id: string): Promise<boolean> {
    try {
      const response = await financeApi.remove(id)
      handleApiSuccess(response)
      forget(id)
      void loadSummary(requestId)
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
    isSummaryLoading,
    isSaving,
    isImporting,
    summary,
    correspondents,
    operationTypes,
    spendingCategories,
    items,
    load,
    loadDirectories,
    applyFilters,
    fetchTransaction,
    createTransaction,
    updateTransaction,
    saveNote,
    saveSpendingCategory,
    deleteSpendingCategory,
    assignSpendingCategory,
    importExpenses,
    importJsonl,
    deleteTransaction
  }
})
