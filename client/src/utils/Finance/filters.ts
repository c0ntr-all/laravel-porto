import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { LocationQuery } from 'vue-router'

export type FinanceDatePreset = 'current-month' | 'previous-month' | 'previous-year'

export interface FinanceFilterState {
  direction: TransactionDirectionEnum | null
  correspondentIds: string[]
  operationTypeIds: string[]
  spendingCategoryIds: string[]
  dateFrom: string | null
  dateTo: string | null
  preset: FinanceDatePreset | null
}

const DATE_PATTERN = /^\d{4}-\d{2}-\d{2}$/

export const FINANCE_DATE_PRESETS: { value: FinanceDatePreset, label: string }[] = [
  { value: 'current-month', label: 'Этот месяц' },
  { value: 'previous-month', label: 'Прошлый месяц' },
  { value: 'previous-year', label: 'Прошлый год' }
]

export function emptyFinanceFilters (): FinanceFilterState {
  return {
    direction: null,
    correspondentIds: [],
    operationTypeIds: [],
    spendingCategoryIds: [],
    dateFrom: null,
    dateTo: null,
    preset: null
  }
}

export function filtersActive (state: FinanceFilterState): boolean {
  return Boolean(
    state.direction ||
    state.correspondentIds.length ||
    state.operationTypeIds.length ||
    state.spendingCategoryIds.length ||
    state.dateFrom ||
    state.dateTo
  )
}

function isoDate (date: Date): string {
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

export function presetRange (preset: FinanceDatePreset, today = new Date()): { from: string, to: string } {
  const year = today.getFullYear()
  const month = today.getMonth()

  if (preset === 'current-month') {
    return {
      from: isoDate(new Date(year, month, 1)),
      to: isoDate(new Date(year, month + 1, 0))
    }
  }

  if (preset === 'previous-month') {
    return {
      from: isoDate(new Date(year, month - 1, 1)),
      to: isoDate(new Date(year, month, 0))
    }
  }

  return {
    from: `${year - 1}-01-01`,
    to: `${year - 1}-12-31`
  }
}

export function detectPreset (
  dateFrom: string | null,
  dateTo: string | null,
  today = new Date()
): FinanceDatePreset | null {
  if (!dateFrom || !dateTo) return null

  const match = FINANCE_DATE_PRESETS.find((item) => {
    const range = presetRange(item.value, today)
    return range.from === dateFrom && range.to === dateTo
  })

  return match?.value ?? null
}

function queryValue (value: LocationQuery[string]): string {
  const raw = Array.isArray(value) ? value[0] : value
  return typeof raw === 'string' ? raw : ''
}

function queryIds (value: LocationQuery[string]): string[] {
  return queryValue(value)
    .split(',')
    .map(item => item.trim())
    .filter(item => /^\d+$/.test(item))
}

function queryDate (value: string): string | null {
  return DATE_PATTERN.test(value) ? value : null
}

export function filtersFromQuery (query: LocationQuery): FinanceFilterState {
  const direction = queryValue(query.direction)
  const dateFrom = queryDate(queryValue(query.from))
  const dateTo = queryDate(queryValue(query.to))

  return {
    direction: direction === TransactionDirectionEnum.Expense || direction === TransactionDirectionEnum.Income
      ? direction
      : null,
    correspondentIds: queryIds(query.correspondents),
    operationTypeIds: queryIds(query.operations),
    spendingCategoryIds: queryIds(query.spending),
    dateFrom,
    dateTo,
    preset: detectPreset(dateFrom, dateTo)
  }
}

export function queryFromFilters (state: FinanceFilterState, transactionId: string | null): LocationQuery {
  const query: LocationQuery = {}

  if (state.direction) query.direction = state.direction
  if (state.correspondentIds.length) query.correspondents = state.correspondentIds.join(',')
  if (state.operationTypeIds.length) query.operations = state.operationTypeIds.join(',')
  if (state.spendingCategoryIds.length) query.spending = state.spendingCategoryIds.join(',')
  if (state.dateFrom) query.from = state.dateFrom
  if (state.dateTo) query.to = state.dateTo
  if (transactionId) query.transaction = transactionId

  return query
}

export function sameFilters (left: FinanceFilterState, right: FinanceFilterState): boolean {
  return left.direction === right.direction &&
    left.dateFrom === right.dateFrom &&
    left.dateTo === right.dateTo &&
    left.correspondentIds.join(',') === right.correspondentIds.join(',') &&
    left.operationTypeIds.join(',') === right.operationTypeIds.join(',') &&
    left.spendingCategoryIds.join(',') === right.spendingCategoryIds.join(',')
}

export function sameLocationQuery (left: LocationQuery, right: LocationQuery): boolean {
  const keys = new Set([...Object.keys(left), ...Object.keys(right)])

  for (const key of keys) {
    if (queryValue(left[key]) !== queryValue(right[key])) return false
  }

  return true
}
