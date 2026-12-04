import { api } from 'src/boot/axios'
import { mapFinanceImportResponse, mapFinanceJsonlImportResponse } from 'src/api/mappers/Finance/transaction.mapper'
import {
  IFinanceImportResult,
  IFinanceJsonlImportResult,
  IFinanceTransactionListQuery,
  IFinanceTransactionPayload,
  IJsonApiResponse
} from 'src/types'

function listUrl (query: IFinanceTransactionListQuery = {}): string {
  const params = new URLSearchParams()

  if (query.cursor) params.set('cursor', query.cursor)
  if (query.perPage) params.set('per_page', String(query.perPage))
  if (query.sort) params.set('sort', query.sort)
  if (query.direction) params.set('filter[direction]', query.direction)
  if (query.operationType) params.set('filter[operation_type]', query.operationType)

  const counterparty = query.counterparty?.trim()
  if (counterparty) params.set('filter[counterparty]', counterparty)
  if (query.occurredOnFrom) params.set('filter[occurred_on_from]', query.occurredOnFrom)
  if (query.occurredOnTo) params.set('filter[occurred_on_to]', query.occurredOnTo)

  const qs = params.toString()
  return qs ? `v1/finance/transactions?${qs}` : 'v1/finance/transactions'
}

export const financeApi = {
  async list (query?: IFinanceTransactionListQuery): Promise<IJsonApiResponse> {
    const response = await api.get(listUrl(query))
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
