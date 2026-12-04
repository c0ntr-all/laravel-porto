export enum TransactionStateEnum {
  Executed = 'executed',
  Cancel = 'cancel',
  Waiting = 'waiting'
}

export const TRANSACTION_STATE_LABELS: Record<TransactionStateEnum, string> = {
  [TransactionStateEnum.Executed]: 'Выполнена',
  [TransactionStateEnum.Cancel]: 'Отменена',
  [TransactionStateEnum.Waiting]: 'Ожидает'
}
