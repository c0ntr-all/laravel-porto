export interface NoteCodeLanguage {
  id: string
  label: string
}

export const NOTE_CODE_LANGUAGES: NoteCodeLanguage[] = [
  { id: 'php', label: 'PHP' },
  { id: 'javascript', label: 'JavaScript' },
  { id: 'vue', label: 'Vue' },
  { id: 'typescript', label: 'TypeScript' },
  { id: 'go', label: 'Go' },
  { id: 'bash', label: 'Bash' },
  { id: 'csharp', label: 'C#' },
  { id: 'cpp', label: 'C++' }
]

const LANGUAGE_IDS = new Set(NOTE_CODE_LANGUAGES.map(language => language.id))

export function isNoteCodeLanguage (value: string | null | undefined): value is string {
  return typeof value === 'string' && LANGUAGE_IDS.has(value)
}

export function noteCodeLanguage (className: string | null | undefined): string | null {
  if (!className) return null

  for (const token of className.split(/\s+/)) {
    if (!token.startsWith('language-')) continue
    const id = token.slice('language-'.length)
    if (isNoteCodeLanguage(id)) return id
  }

  return null
}

export function noteCodeLanguageLabel (id: string | null): string {
  return NOTE_CODE_LANGUAGES.find(language => language.id === id)?.label ?? ''
}

export function codeText (element: Node): string {
  const parts: string[] = []

  element.childNodes.forEach((node) => {
    if (node.nodeType === Node.TEXT_NODE) {
      parts.push(node.textContent ?? '')
      return
    }

    if (!(node instanceof HTMLElement)) return

    if (node.tagName === 'BR') {
      parts.push('\n')
      return
    }

    const block = node.tagName === 'DIV' || node.tagName === 'P'
    if (block && parts.length && !parts[parts.length - 1]?.endsWith('\n')) parts.push('\n')
    parts.push(codeText(node))
  })

  return parts.join('').replace(/\u00a0/g, ' ').replace(/\n$/, '')
}
