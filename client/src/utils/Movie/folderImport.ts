import axios from 'axios'
import { getApiErrorMessage } from 'src/utils/apiNotify'

export const FOLDER_CSV_MAX_BYTES = 5 * 1024 * 1024

export const FOLDER_CSV_COLUMNS = ['id', 'datetime'] as const

export const FOLDER_CSV_SAMPLE = [
  'id;datetime',
  '326;01.07.2026, 17:51',
  '435;02.12.2026, 18:40'
].join('\n')

const CSV_EXTENSIONS = new Set(['csv', 'txt'])

export interface IFolderMovieImportResult {
  attached: number
  updated: number
}

export function folderCsvExtension (name: string): string {
  const extension = name.split('.').pop()?.toLowerCase() ?? ''
  return extension === name.toLowerCase() ? '' : extension
}

export function validateFolderCsvFile (file: File): string | null {
  const extension = folderCsvExtension(file.name)

  if (!CSV_EXTENSIONS.has(extension)) {
    return 'Нужен файл .csv или .txt'
  }

  if (file.size === 0) {
    return 'Файл пустой'
  }

  if (file.size > FOLDER_CSV_MAX_BYTES) {
    return 'Файл больше 5 МБ'
  }

  return null
}

export function formatFolderFileSize (bytes: number): string {
  if (bytes < 1024) return `${bytes} Б`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} КБ`
  return `${(bytes / (1024 * 1024)).toFixed(1)} МБ`
}

export function folderImportSummary (result: IFolderMovieImportResult): string {
  const parts: string[] = []

  if (result.attached > 0) {
    parts.push(`Добавлено фильмов: ${result.attached}.`)
  }

  if (result.updated > 0) {
    parts.push(`Обновлена дата добавления: ${result.updated}.`)
  }

  return parts.join(' ') || 'Фильмы добавлены в папку.'
}

export function folderImportErrors (error: unknown): string[] {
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

export function downloadFolderCsvSample (): void {
  const blob = new Blob([`\uFEFF${FOLDER_CSV_SAMPLE}\n`], { type: 'text/csv;charset=utf-8' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = 'filmy-papka-primer.csv'
  link.click()
  URL.revokeObjectURL(url)
}
