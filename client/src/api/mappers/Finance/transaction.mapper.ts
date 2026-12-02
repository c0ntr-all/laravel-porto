import { TransactionDirectionEnum } from 'src/enums/Finance/TransactionDirectionEnum'
import { TransactionOperationTypeEnum } from 'src/enums/Finance/TransactionOperationTypeEnum'
import { IFinanceTransaction, IJsonApiResponse } from 'src/types'
import { mapResponse } from 'src/utils/jsonApiMapper'

const DIRECTIONS = new Set<string>(Object.values(TransactionDirectionEnum))
const OPERATIONS = new Set<string>(Object.values(TransactionOperationTypeEnum))

function asString (value: unknown): string | null {
  return typeof value === 'string' ? value : null
}

function asDirection (value: unknown): TransactionDirectionEnum {
  const direction = asString(value)

  return direction && DIRECTIONS.has(direction)
    ? direction as TransactionDirectionEnum
    : TransactionDirectionEnum.Expense
}

function asOperation (value: unknown): TransactionOperationTypeEnum {
  const operation = asString(value)

  return operation && OPERATIONS.has(operation)
    ? operation as TransactionOperationTypeEnum
    : TransactionOperationTypeEnum.Other
}

export function normalizeTransaction (raw: Record<string, unknown>): IFinanceTransaction {
  return {
    id: asString(raw.id) ?? '',
    amount: asString(raw.amount) ?? '0.00',
    direction: asDirection(raw.direction),
    counterparty: asString(raw.counterparty) ?? '',
    operation_type: asOperation(raw.operation_type),
    occurred_on: asString(raw.occurred_on) ?? '',
    occurred_time: asString(raw.occurred_time),
    created_at: asString(raw.created_at),
    updated_at: asString(raw.updated_at)
  }
}

export function mapTransactionResponse (response: IJsonApiResponse): IFinanceTransaction {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Операция не найдена')
  }

  return normalizeTransaction(raw)
}

export function mapTransactionsResponse (response: IJsonApiResponse): IFinanceTransaction[] {
  return mapResponse(response).map(item => normalizeTransaction(item))
}
