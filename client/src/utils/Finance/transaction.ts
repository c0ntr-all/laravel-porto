import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TRANSACTION_PAYMENT_LABELS, TransactionPaymentTypeEnum } from 'src/enums/Finance/TransactionPaymentTypeEnum'
import { TRANSACTION_STATE_LABELS, TransactionStateEnum } from 'src/enums/Finance/TransactionStateEnum'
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

export function transactionDirectionIcon (
  direction: TransactionDirectionEnum | null,
  state: TransactionStateEnum
): string {
  if (state === TransactionStateEnum.Cancel) return 'block'
  if (state === TransactionStateEnum.Waiting) return 'schedule'
  if (direction === TransactionDirectionEnum.Income) return 'arrow_upward'
  if (direction === TransactionDirectionEnum.Expense) return 'arrow_downward'
  return 'remove'
}

export function transactionStateLabel (state: TransactionStateEnum): string {
  return TRANSACTION_STATE_LABELS[state] ?? state
}

export function transactionPaymentLabel (paymentType: TransactionPaymentTypeEnum): string {
  return TRANSACTION_PAYMENT_LABELS[paymentType] ?? paymentType
}

function currencyUnit (currency: string | null): string {
  if (!currency || currency === 'RUB') return ' ₽'
  return ` ${currency}`
}

export function formatTransactionAmount (
  transaction: Pick<IFinanceTransaction, 'amount' | 'currency'>
): string {
  if (transaction.amount == null || transaction.amount === '') {
    return 'Без суммы'
  }

  const value = Number(transaction.amount)
  if (!Number.isFinite(value)) return transaction.amount

  const formatted = amountFormat.format(Math.abs(value))
  const sign = value > 0 ? '+' : value < 0 ? '−' : ''

  return `${sign}${formatted}${currencyUnit(transaction.currency)}`
}

export function formatMoney (
  amount: string | number | null,
  currency: string | null = 'RUB'
): string {
  const value = typeof amount === 'number' ? amount : Number(amount)
  if (!Number.isFinite(value)) return `0,00${currencyUnit(currency)}`

  return `${amountFormat.format(Math.abs(value))}${currencyUnit(currency)}`
}

export function operationsCountLabel (count: number): string {
  const mod10 = count % 10
  const mod100 = count % 100

  if (mod10 === 1 && mod100 !== 11) return `${count} операция`
  if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return `${count} операции`

  return `${count} операций`
}

export function formatTransactionBalance (
  amount: string | null,
  currency: string | null
): string | null {
  if (amount == null || amount === '') return null

  const value = Number(amount)
  if (!Number.isFinite(value)) return null

  return `Остаток ${amountFormat.format(value)}${currencyUnit(currency)}`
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
