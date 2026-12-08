import axios from 'axios'
import { IFinanceImportResult, IFinanceJsonlImportResult } from 'src/types'
import { getApiErrorMessage } from 'src/utils/apiNotify'

export const FINANCE_CSV_MAX_BYTES = 5 * 1024 * 1024

export const FINANCE_CSV_COLUMNS = ['Дата', 'Цель', 'Операция', 'Сумма'] as const

export const FINANCE_CSV_SAMPLE = [
  'Дата;Цель;Операция;Сумма',
  '01.12.2026;Пятёрочка;Продукты;10,50',
  '02.12.2026;Метро;Проезд;20'
].join('\n')

const CSV_EXTENSIONS = new Set(['csv', 'txt'])

export function financeCsvExtension (name: string): string {
  const extension = name.split('.').pop()?.toLowerCase() ?? ''
  return extension === name.toLowerCase() ? '' : extension
}

export function validateFinanceCsvFile (file: File): string | null {
  const extension = financeCsvExtension(file.name)

  if (!CSV_EXTENSIONS.has(extension)) {
    return 'Нужен файл .csv или .txt'
  }

  if (file.size === 0) {
    return 'Файл пустой'
  }

  if (file.size > FINANCE_CSV_MAX_BYTES) {
    return 'Файл больше 5 МБ'
  }

  return null
}

export function formatFinanceFileSize (bytes: number): string {
  if (bytes < 1024) return `${bytes} Б`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} КБ`
  return `${(bytes / (1024 * 1024)).toFixed(1)} МБ`
}

export function financeImportSummary (result: IFinanceImportResult): string {
  const parts = [`Загружено операций: ${result.created}.`]

  if (result.skipped > 0) {
    parts.push(`Уже были в базе: ${result.skipped}.`)
  }

  parts.push(
    `Новых целей: ${result.counterpartiesCreated}.`,
    `Новых типов операций: ${result.operationTypesCreated}.`
  )

  return parts.join(' ')
}

export function financeImportErrors (error: unknown): string[] {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data as { errors?: { file?: unknown } } | undefined
    const file = data?.errors?.file

    if (Array.isArray(file)) {
      const messages = file.map(item => String(item).trim()).filter(Boolean)
      if (messages.length) return messages
    }

    if (typeof file === 'string' && file.trim()) {
      return [file.trim()]
    }
  }

  return [getApiErrorMessage(error, 'Не удалось загрузить файл')]
}

export const FINANCE_JSONL_MAX_BYTES = 10 * 1024 * 1024

export const FINANCE_JSONL_FIELDS = [
  'uohId',
  'date',
  'state.category',
  'description',
  'correspondent',
  'operationAmount'
] as const

export const FINANCE_JSONL_SAMPLE = [
  '{"uohId":"cb248e69-3e5e-4ec2-965e-b7a90f3698d2","date":"03.12.2026T18:04:27","state":{"category":"executed"},"description":"Оплата товаров и услуг","correspondent":"Пятёрочка","operationAmount":{"amount":-225,"currencyCode":"RUB"}}',
  '{"uohId":"cancel-1","date":"03.12.2026T17:54:10","state":{"category":"cancel"},"description":"Оплата товаров и услуг","correspondent":"Магнит","operationAmount":{"amount":-80.5,"currencyCode":"RUB"}}'
].join('\n')

const JSONL_EXTENSIONS = new Set(['jsonl', 'json', 'txt'])

export function validateFinanceJsonlFile (file: File): string | null {
  const extension = financeCsvExtension(file.name)

  if (!JSONL_EXTENSIONS.has(extension)) {
    return 'Нужен файл .jsonl, .json или .txt'
  }

  if (file.size === 0) {
    return 'Файл пустой'
  }

  if (file.size > FINANCE_JSONL_MAX_BYTES) {
    return 'Файл больше 10 МБ'
  }

  return null
}

export function financeJsonlImportSummary (result: IFinanceJsonlImportResult): string {
  if (result.created === 0 && result.skipped > 0) {
    return `Новых операций нет. Уже были в списке: ${result.skipped}.`
  }

  return [
    `Новых операций: ${result.created}.`,
    `Пропущено, потому что уже были: ${result.skipped}.`,
    `Новых корреспондентов: ${result.correspondentsCreated}.`,
    `Новых типов операций: ${result.operationTypesCreated}.`,
    `Бонусов: ${result.bonusesCreated}.`
  ].join(' ')
}

export function downloadFinanceJsonlSample (): void {
  const blob = new Blob([`${FINANCE_JSONL_SAMPLE}\n`], { type: 'application/x-ndjson;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = 'operacii-primer.jsonl'
  link.click()
  URL.revokeObjectURL(url)
}

export function downloadFinanceCsvSample (): void {
  const blob = new Blob([`\uFEFF${FINANCE_CSV_SAMPLE}\n`], { type: 'text/csv;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = 'rashody-primer.csv'
  link.click()
  URL.revokeObjectURL(url)
}
