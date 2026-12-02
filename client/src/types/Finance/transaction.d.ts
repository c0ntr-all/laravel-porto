import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TransactionOperationTypeEnum } from 'src/enums/Finance/TransactionOperationTypeEnum'

export interface IFinanceTransaction {
  id: string
  amount: string
  direction: TransactionDirectionEnum
  counterparty: string
  operation_type: TransactionOperationTypeEnum
  occurred_on: string
  occurred_time: string | null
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
