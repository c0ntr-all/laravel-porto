import { api } from 'src/boot/axios'
import {
  mapDirectoryResponse,
  mapFinanceImportResponse,
  mapFinanceJsonlImportResponse,
  mapFinanceSummary,
  mapSpendingCategoriesResponse
} from 'src/api/mappers/Finance/transaction.mapper'
import {
  IFinanceDirectoryItem,
  IFinanceImportResult,
  IFinanceJsonlImportResult,
  IFinanceSpendingAssignment,
  IFinanceSpendingCategory,
  IFinanceSummary,
  IFinanceTransactionListQuery,
  IFinanceTransactionPayload,
  IJsonApiResponse
} from 'src/types'

function filterParams (query: IFinanceTransactionListQuery = {}): URLSearchParams {
  const params = new URLSearchParams()

  if (query.direction) params.set('filter[direction]', query.direction)
  if (query.correspondentIds?.length) {
    params.set('filter[correspondent_id]', query.correspondentIds.join(','))
  }
  if (query.operationTypeIds?.length) {
    params.set('filter[operation_type_id]', query.operationTypeIds.join(','))
  }
  if (query.spendingCategoryIds?.length) {
    params.set('filter[spending_category_id]', query.spendingCategoryIds.join(','))
  }
  if (query.dateFrom) params.set('filter[date_from]', query.dateFrom)
  if (query.dateTo) params.set('filter[date_to]', query.dateTo)

  return params
}

function listUrl (query: IFinanceTransactionListQuery = {}): string {
  const params = filterParams(query)

  if (query.cursor) params.set('cursor', query.cursor)
  if (query.perPage) params.set('per_page', String(query.perPage))
  if (query.sort) params.set('sort', query.sort)

  const qs = params.toString()
  return qs ? `v1/finance/transactions?${qs}` : 'v1/finance/transactions'
}

function summaryUrl (query: IFinanceTransactionListQuery = {}): string {
  const qs = filterParams(query).toString()
  return qs ? `v1/finance/transactions/summary?${qs}` : 'v1/finance/transactions/summary'
}

export const financeApi = {
  async list (query?: IFinanceTransactionListQuery): Promise<IJsonApiResponse> {
    const response = await api.get(listUrl(query))
    return response.data
  },

  async summary (query?: IFinanceTransactionListQuery): Promise<IFinanceSummary> {
    const response = await api.get(summaryUrl(query))
    return mapFinanceSummary(response.data)
  },

  async listCorrespondents (): Promise<IFinanceDirectoryItem[]> {
    const response = await api.get('v1/finance/correspondents')
    return mapDirectoryResponse(response.data)
  },

  async listOperationTypes (): Promise<IFinanceDirectoryItem[]> {
    const response = await api.get('v1/finance/operation-types')
    return mapDirectoryResponse(response.data)
  },

  async listSpendingCategories (): Promise<IFinanceSpendingCategory[]> {
    const response = await api.get('v1/finance/spending-categories')
    return mapSpendingCategoriesResponse(response.data)
  },

  async createSpendingCategory (payload: { name: string, icon: string }): Promise<IJsonApiResponse> {
    const response = await api.post('v1/finance/spending-categories', payload)
    return response.data
  },

  async updateSpendingCategory (id: string, payload: { name: string, icon: string }): Promise<IJsonApiResponse> {
    const response = await api.patch(`v1/finance/spending-categories/${id}`, payload)
    return response.data
  },

  async removeSpendingCategory (id: string): Promise<IJsonApiResponse> {
    const response = await api.delete(`v1/finance/spending-categories/${id}`)
    return response.data
  },

  async assignSpendingCategory (payload: IFinanceSpendingAssignment): Promise<IJsonApiResponse> {
    const response = await api.put('v1/finance/spending-assignments', {
      spending_category_id: payload.spendingCategoryId === null ? null : Number(payload.spendingCategoryId),
      spendable_type: payload.spendableType,
      spendable_id: Number(payload.spendableId)
    })
    return response.data
  },

  async get (id: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/finance/transactions/${id}`)
    return response.data
  },

  async create (payload: IFinanceTransactionPayload): Promise<IJsonApiResponse> {
    const response = await api.post('v1/finance/transactions', payload)
    return response.data
  },

  async update (id: string, payload: IFinanceTransactionPayload): Promise<IJsonApiResponse> {
    const response = await api.patch(`v1/finance/transactions/${id}`, payload)
    return response.data
  },

  async updateNote (id: string, note: string | null): Promise<IJsonApiResponse> {
    const response = await api.patch(`v1/finance/transactions/${id}/note`, { note })
    return response.data
  },

  async remove (id: string): Promise<IJsonApiResponse> {
    const response = await api.delete(`v1/finance/transactions/${id}`)
    return response.data
  },

  async importExpenses (file: File): Promise<IFinanceImportResult> {
    const formData = new FormData()
    formData.append('file', file)
    const response = await api.post('v1/finance/transactions/import', formData)
    return mapFinanceImportResponse(response.data)
  },

  async importJsonl (file: File): Promise<IFinanceJsonlImportResult> {
    const formData = new FormData()
    formData.append('file', file)
    const response = await api.post('v1/finance/transactions/import-jsonl', formData)
    return mapFinanceJsonlImportResponse(response.data)
  }
}
