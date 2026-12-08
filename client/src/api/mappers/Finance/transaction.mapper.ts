import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TransactionOperationTypeEnum } from 'src/enums/Finance/TransactionOperationTypeEnum'
import { TransactionPaymentTypeEnum } from 'src/enums/Finance/TransactionPaymentTypeEnum'
import { TransactionStateEnum } from 'src/enums/Finance/TransactionStateEnum'
import {
  IFinanceAssignedCategory,
  IFinanceBonus,
  IFinanceDirectoryItem,
  IFinanceFlowBucket,
  IFinanceImportResult,
  IFinanceJsonlImportResult,
  IFinanceSpendingCategory,
  IFinanceSpendingSlice,
  IFinanceSummary,
  IFinanceTransaction,
  IJsonApiResponse
} from 'src/types'
import { transactionOperationLabel } from 'src/utils/Finance/transaction'
import { mapResponse } from 'src/utils/jsonApiMapper'

const DIRECTIONS = new Set<string>(Object.values(TransactionDirectionEnum))
const OPERATIONS = new Set<string>(Object.values(TransactionOperationTypeEnum))
const STATES = new Set<string>(Object.values(TransactionStateEnum))
const PAYMENTS = new Set<string>(Object.values(TransactionPaymentTypeEnum))

function asString (value: unknown): string | null {
  return typeof value === 'string' ? value : null
}

function asCount (value: unknown): number {
  const parsed = typeof value === 'number' ? value : Number(value)
  return Number.isFinite(parsed) ? parsed : 0
}

function asDictionaryName (value: unknown): string | null {
  if (!value || typeof value !== 'object') return null

  const name = (value as { name?: unknown }).name
  return typeof name === 'string' ? name : null
}

function asBoolean (value: unknown): boolean {
  return value === true || value === 1 || value === '1' || value === 'true'
}

function asDecimal (value: unknown): string | null {
  if (typeof value === 'number' && Number.isFinite(value)) {
    return value.toFixed(2)
  }

  return asString(value)
}

function asDirection (value: unknown): TransactionDirectionEnum | null {
  const direction = asString(value)

  return direction && DIRECTIONS.has(direction)
    ? direction as TransactionDirectionEnum
    : null
}

function asState (value: unknown): TransactionStateEnum {
  const state = asString(value)

  return state && STATES.has(state)
    ? state as TransactionStateEnum
    : TransactionStateEnum.Executed
}

function asPayment (value: unknown): TransactionPaymentTypeEnum | null {
  const payment = asString(value)

  return payment && PAYMENTS.has(payment)
    ? payment as TransactionPaymentTypeEnum
    : null
}

function asOperation (value: unknown): TransactionOperationTypeEnum {
  const operation = asString(value)

  return operation && OPERATIONS.has(operation)
    ? operation as TransactionOperationTypeEnum
    : TransactionOperationTypeEnum.Other
}

export function normalizeTransaction (raw: Record<string, unknown>): IFinanceTransaction {
  const operationName = asDictionaryName(raw.operation_type)
  const operationType = asOperation(operationName ? null : raw.operation_type)

  return {
    id: asString(raw.id) ?? '',
    is_nfc: asBoolean(raw.is_nfc),
    external_transaction_id: asString(raw.external_transaction_id),
    correspondent_id: asString(raw.correspondent_id) ?? '',
    operation_type_id: asString(raw.operation_type_id) ?? '',
    correspondent: asDictionaryName(raw.correspondent) ?? '',
    operation_type: operationType,
    operation_name: operationName || transactionOperationLabel(operationType),
    card: asString(raw.card),
    amount: asDecimal(raw.amount),
    currency: asString(raw.currency),
    direction: asDirection(raw.direction),
    state: asState(raw.state),
    payment_type: asPayment(raw.payment_type),
    balance_after_transaction: asDecimal(raw.balance_after_transaction),
    date: asString(raw.date) ?? '',
    time: asString(raw.time),
    note: asString(raw.note),
    spending_category: asAssignedCategory(raw.spending_category),
    bonuses: asBonuses(raw.bonuses),
    created_at: asString(raw.created_at),
    updated_at: asString(raw.updated_at)
  }
}

export function mapFinanceImportResponse (payload: unknown): IFinanceImportResult {
  const body = payload && typeof payload === 'object' ? payload as Record<string, unknown> : {}
  const data = body.data && typeof body.data === 'object' ? body.data as Record<string, unknown> : {}
  const meta = body.meta && typeof body.meta === 'object' ? body.meta as Record<string, unknown> : {}

  return {
    created: asCount(data.created),
    counterpartiesCreated: asCount(data.counterparties_created),
    operationTypesCreated: asCount(data.operation_types_created),
    skipped: asCount(data.skipped),
    message: asString(meta.message) ?? ''
  }
}

function asBonuses (value: unknown): IFinanceBonus[] {
  if (!Array.isArray(value)) return []

  return value.flatMap((item) => {
    if (!item || typeof item !== 'object') return []

    const bonus = item as Record<string, unknown>
    const id = asString(bonus.id)
    if (!id) return []

    return [{
      id,
      name: asString(bonus.name) ?? '',
      income: asDecimal(bonus.income) ?? '0.00',
      outcome: asDecimal(bonus.outcome) ?? '0.00'
    }]
  })
}

function asBucket (value: unknown): IFinanceFlowBucket {
  const bucket = value && typeof value === 'object' ? value as Record<string, unknown> : {}

  return {
    amount: asDecimal(bucket.amount) ?? '0.00',
    count: asCount(bucket.count)
  }
}

export function mapFinanceSummary (payload: unknown): IFinanceSummary {
  const body = payload && typeof payload === 'object' ? payload as Record<string, unknown> : {}
  const data = body.data && typeof body.data === 'object' ? body.data as Record<string, unknown> : {}

  return {
    income: asBucket(data.income),
    expense: asBucket(data.expense),
    transfer: asBucket(data.transfer),
    categories: asSpendingSlices(data.categories)
  }
}

export function mapDirectoryResponse (response: IJsonApiResponse): IFinanceDirectoryItem[] {
  return mapResponse(response).flatMap((item) => {
    const id = typeof item.id === 'string' || typeof item.id === 'number' ? String(item.id) : ''
    if (!id) return []

    return [{
      id,
      name: asString(item.name) ?? '',
      key: asString(item.key) ?? '',
      spending_category: asAssignedCategory(item.spending_category)
    }]
  })
}

export function mapSpendingCategoriesResponse (response: IJsonApiResponse): IFinanceSpendingCategory[] {
  return mapResponse(response).flatMap((item) => {
    const id = typeof item.id === 'string' || typeof item.id === 'number' ? String(item.id) : ''
    if (!id) return []

    return [{
      id,
      name: asString(item.name) ?? '',
      icon: asString(item.icon) ?? 'category',
      created_at: asString(item.created_at),
      updated_at: asString(item.updated_at)
    }]
  })
}

function asAssignedCategory (value: unknown): IFinanceAssignedCategory | null {
  if (!value || typeof value !== 'object') return null

  const category = value as Record<string, unknown>
  const id = typeof category.id === 'string' || typeof category.id === 'number' ? String(category.id) : ''
  if (!id) return null

  const source = asString(category.source)

  return {
    id,
    name: asString(category.name) ?? '',
    icon: asString(category.icon) ?? 'category',
    source: source === 'transaction' || source === 'correspondent' ? source : null
  }
}

function asSpendingSlices (value: unknown): IFinanceSpendingSlice[] {
  if (!Array.isArray(value)) return []

  return value.flatMap((item) => {
    if (!item || typeof item !== 'object') return []

    const slice = item as Record<string, unknown>
    const id = slice.id == null || slice.id === ''
      ? null
      : (typeof slice.id === 'string' || typeof slice.id === 'number' ? String(slice.id) : null)

    return [{
      id,
      name: asString(slice.name) ?? 'Без вида',
      icon: asString(slice.icon) ?? 'category',
      amount: asDecimal(slice.amount) ?? '0.00',
      count: asCount(slice.count)
    }]
  })
}

export function mapFinanceJsonlImportResponse (payload: unknown): IFinanceJsonlImportResult {
  const body = payload && typeof payload === 'object' ? payload as Record<string, unknown> : {}
  const data = body.data && typeof body.data === 'object' ? body.data as Record<string, unknown> : {}
  const meta = body.meta && typeof body.meta === 'object' ? body.meta as Record<string, unknown> : {}

  return {
    created: asCount(data.created),
    correspondentsCreated: asCount(data.correspondents_created),
    operationTypesCreated: asCount(data.operation_types_created),
    bonusesCreated: asCount(data.bonuses_created),
    skipped: asCount(data.skipped),
    message: asString(meta.message) ?? ''
  }
}

export function mapTransactionResponse (response: IJsonApiResponse): IFinanceTransaction {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Операция не найдена')
  }

  return normalizeTransaction(raw)
}

export function mapTransactionsResponse (response: IJsonApiResponse): IFinanceTransaction[] {
  return mapResponse(response).map(item => normalizeTransaction(item))
}
