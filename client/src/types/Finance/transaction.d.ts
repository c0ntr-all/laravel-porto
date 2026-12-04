import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TransactionOperationTypeEnum } from 'src/enums/Finance/TransactionOperationTypeEnum'
import { TransactionPaymentTypeEnum } from 'src/enums/Finance/TransactionPaymentTypeEnum'
import { TransactionStateEnum } from 'src/enums/Finance/TransactionStateEnum'

export interface IFinanceTransaction {
  id: string
  is_nfc: boolean
  external_transaction_id: string | null
  correspondent_id: string
  operation_type_id: string
  correspondent: string
  operation_type: TransactionOperationTypeEnum
  operation_name: string
  card: string | null
  amount: string | null
  currency: string | null
  direction: TransactionDirectionEnum | null
  state: TransactionStateEnum
  payment_type: TransactionPaymentTypeEnum | null
  balance_after_transaction: string | null
  date: string
  time: string | null
  created_at: string | null
  updated_at: string | null
}

export interface IFinanceTransactionPayload {
  amount: string
  direction: TransactionDirectionEnum
  counterparty: string
  operation_type: TransactionOperationTypeEnum
  occurred_on: string
  occurred_time?: string | null
}

export interface IFinanceImportResult {
  created: number
  counterpartiesCreated: number
  operationTypesCreated: number
  message: string
}

export interface IFinanceJsonlImportResult {
  created: number
  correspondentsCreated: number
  operationTypesCreated: number
  bonusesCreated: number
  skipped: number
  message: string
}

export interface IFinanceTransactionListQuery {
  cursor?: string | null
  perPage?: number
  direction?: TransactionDirectionEnum | null
  operationType?: TransactionOperationTypeEnum | null
  counterparty?: string | null
  occurredOnFrom?: string | null
  occurredOnTo?: string | null
  sort?: string | null
}
