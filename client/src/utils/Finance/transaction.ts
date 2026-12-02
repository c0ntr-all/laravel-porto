import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import {
  TRANSACTION_OPERATION_ICONS,
  TRANSACTION_OPERATION_LABELS,
  TransactionOperationTypeEnum
} from 'src/enums/Finance/TransactionOperationTypeEnum'
import { IFinanceTransaction } from 'src/types'

const amountFormat = new Intl.NumberFormat('ru-RU', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2
})

const dateFormat = new Intl.DateTimeFormat('ru-RU', {
  day: 'numeric',
  month: 'short',
  year: 'numeric'
})

export function transactionIcon (operationType: TransactionOperationTypeEnum): string {
  return TRANSACTION_OPERATION_ICONS[operationType] ?? 'receipt_long'
}

export function transactionOperationLabel (operationType: TransactionOperationTypeEnum): string {
  return TRANSACTION_OPERATION_LABELS[operationType] ?? operationType
}

export function formatTransactionAmount (transaction: Pick<IFinanceTransaction, 'amount' | 'direction'>): string {
  const value = Number(transaction.amount)
  const formatted = amountFormat.format(Number.isFinite(value) ? Math.abs(value) : 0)
  const sign = transaction.direction === TransactionDirectionEnum.Income ? '+' : '−'

  return `${sign}${formatted} ₽`
}

export function formatTransactionDate (occurredOn: string, occurredTime: string | null): string {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(occurredOn)
  if (!match) {
    return occurredOn
  }

  const date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
  const label = dateFormat.format(date)
  const time = occurredTime ? occurredTime.slice(0, 5) : ''

  return time ? `${label}, ${time}` : label
}

export function todayIsoDate (): string {
  const now = new Date()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')

  return `${now.getFullYear()}-${month}-${day}`
}

export function normalizeAmountInput (value: string): string | null {
  const normalized = value.trim().replace(/\s/g, '').replace(',', '.')
  if (!/^\d+(\.\d{1,2})?$/.test(normalized)) {
    return null
  }

  const amount = Number(normalized)
  if (!Number.isFinite(amount) || amount <= 0 || amount > 9999999999999.99) {
    return null
  }

  return amount.toFixed(2)
}
