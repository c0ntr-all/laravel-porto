import axios, { AxiosError } from 'axios'
import { Notify } from 'quasar'

type LaravelErrorBag = {
  message?: string
  errors?: Record<string, string[] | string>
}

export function isRequestCanceled(error: unknown): boolean {
  return axios.isCancel(error) ||
    (error instanceof AxiosError && error.code === AxiosError.ERR_CANCELED)
}

function collectLaravelValidationMessages(
  errors: Record<string, string[] | string>
): string[] {
  const messages: string[] = []

  for (const [field, value] of Object.entries(errors)) {
    const fieldMessages = Array.isArray(value) ? value : [value]

    for (const item of fieldMessages) {
      const text = String(item ?? '').trim()
      if (!text) {
        continue
      }

      messages.push(`${field}: ${text}`)
    }
  }

  return messages
}

export function getApiErrorMessage(
  error: unknown,
  fallback = 'Unknown error occurred'
): string {
  if (typeof error === 'string') {
    const trimmed = error.trim()
    return trimmed || fallback
  }

  if (error instanceof AxiosError) {
    const data = error.response?.data as LaravelErrorBag | undefined

    if (data?.errors && typeof data.errors === 'object') {
      const validationMessages = collectLaravelValidationMessages(data.errors)
      if (validationMessages.length) {
        return validationMessages.join('\n')
      }
    }

    const responseMessage = data?.message?.trim()
    if (responseMessage) {
      return responseMessage
    }

    const axiosMessage = error.message?.trim()
    if (axiosMessage) {
      return axiosMessage
    }
  }

  if (error instanceof Error) {
    const message = error.message?.trim()
    if (message) {
      return message
    }
  }

  return fallback
}

export function handleApiError(error: unknown) {
  if (isRequestCanceled(error)) {
    return
  }

  const message = getApiErrorMessage(error)

  console.error(message)

  Notify.create({
    type: 'negative',
    message,
    multiLine: message.includes('\n'),
    timeout: message.includes('\n') ? 8000 : 5000
  })
}

export function handleApiSuccess(response: unknown | void) {
  const meta = response && typeof response === 'object' && 'meta' in response
    ? (response as { meta?: { message?: string } }).meta
    : undefined
  const message = meta?.message || 'The action was done!'

  Notify.create({
    type: 'positive',
    message
  })
}
