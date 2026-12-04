export enum TransactionPaymentTypeEnum {
  Payment = 'payment',
  UfsPayment = 'ufsPayment'
}

export const TRANSACTION_PAYMENT_LABELS: Record<TransactionPaymentTypeEnum, string> = {
  [TransactionPaymentTypeEnum.Payment]: 'Платёж',
  [TransactionPaymentTypeEnum.UfsPayment]: 'Перевод'
}
