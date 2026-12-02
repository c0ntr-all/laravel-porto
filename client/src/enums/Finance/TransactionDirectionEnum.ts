export enum TransactionDirectionEnum {
  Expense = 'expense',
  Income = 'income'
}

export const TRANSACTION_DIRECTION_LABELS: Record<TransactionDirectionEnum, string> = {
  [TransactionDirectionEnum.Expense]: 'Расход',
  [TransactionDirectionEnum.Income]: 'Доход'
}

export const TRANSACTION_DIRECTION_OPTIONS = [
  { label: TRANSACTION_DIRECTION_LABELS[TransactionDirectionEnum.Expense], value: TransactionDirectionEnum.Expense },
  { label: TRANSACTION_DIRECTION_LABELS[TransactionDirectionEnum.Income], value: TransactionDirectionEnum.Income }
]
