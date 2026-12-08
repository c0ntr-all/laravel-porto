import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TransactionOperationTypeEnum } from 'src/enums/Finance/TransactionOperationTypeEnum'
import { TransactionPaymentTypeEnum } from 'src/enums/Finance/TransactionPaymentTypeEnum'
import { TransactionStateEnum } from 'src/enums/Finance/TransactionStateEnum'

export interface IFinanceBonus {
  id: string
  name: string
  income: string
  outcome: string
}

export interface IFinanceAssignedCategory {
  id: string
  name: string
  icon: string
  source?: 'transaction' | 'correspondent' | null
}

export interface IFinanceSpendingCategory {
  id: string
  name: string
  icon: string
  created_at: string | null
  updated_at: string | null
}

export interface IFinanceSpendingSlice {
  id: string | null
  name: string
  icon: string
  amount: string
  count: number
}

export interface IFinanceSpendingAssignment {
  spendingCategoryId: string | null
  spendableType: 'finance_transactions' | 'finance_correspondents'
  spendableId: string
}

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
  note: string | null
  spending_category: IFinanceAssignedCategory | null
  bonuses: IFinanceBonus[]
  created_at: string | null
  updated_at: string | null
}

export interface IFinanceDirectoryItem {
  id: string
  name: string
  key: string
  spending_category: IFinanceAssignedCategory | null
}

export interface IFinanceFlowBucket {
  amount: string
  count: number
}

export interface IFinanceSummary {
  income: IFinanceFlowBucket
  expense: IFinanceFlowBucket
  transfer: IFinanceFlowBucket
  categories: IFinanceSpendingSlice[]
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
  skipped: number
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
  correspondentIds?: string[]
  operationTypeIds?: string[]
  spendingCategoryIds?: string[]
  dateFrom?: string | null
  dateTo?: string | null
  sort?: string | null
}
