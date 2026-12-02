export enum TransactionOperationTypeEnum {
  Transfer = 'transfer',
  Salary = 'salary',
  Refund = 'refund',
  Purchase = 'purchase',
  Payment = 'payment',
  Other = 'other'
}

export const TRANSACTION_OPERATION_LABELS: Record<TransactionOperationTypeEnum, string> = {
  [TransactionOperationTypeEnum.Transfer]: 'Перевод',
  [TransactionOperationTypeEnum.Salary]: 'Зарплата',
  [TransactionOperationTypeEnum.Refund]: 'Возврат',
  [TransactionOperationTypeEnum.Purchase]: 'Покупка',
  [TransactionOperationTypeEnum.Payment]: 'Платёж',
  [TransactionOperationTypeEnum.Other]: 'Другое'
}

export const TRANSACTION_OPERATION_ICONS: Record<TransactionOperationTypeEnum, string> = {
  [TransactionOperationTypeEnum.Transfer]: 'swap_horiz',
  [TransactionOperationTypeEnum.Salary]: 'payments',
  [TransactionOperationTypeEnum.Refund]: 'undo',
  [TransactionOperationTypeEnum.Purchase]: 'shopping_bag',
  [TransactionOperationTypeEnum.Payment]: 'credit_card',
  [TransactionOperationTypeEnum.Other]: 'receipt_long'
}

export const TRANSACTION_OPERATION_OPTIONS = (
  Object.values(TransactionOperationTypeEnum) as TransactionOperationTypeEnum[]
).map(value => ({
  label: TRANSACTION_OPERATION_LABELS[value],
  value
}))
