import type { IEditorElementDefinition } from 'src/types'
import CodeLanguageFields from 'src/components/client/Notes/editor/code/CodeLanguageFields.vue'
import { isNoteCodeLanguage, noteCodeLanguage } from 'src/utils/Notes/noteCode'

interface CodeLanguageValue {
  language: string
}

function codeNode (element: HTMLElement): HTMLElement | null {
  if (element.tagName === 'CODE') return element
  const nested = element.querySelector('code')
  return nested instanceof HTMLElement ? nested : null
}

function isNoteCode (element: HTMLElement, content: HTMLElement): boolean {
  if (!content.contains(element)) return false
  if (element.closest('pre.note-code')) return true
  return element.classList.contains('note-code')
}

function readLanguage (element: HTMLElement): CodeLanguageValue {
  const code = codeNode(element) ?? element
  return {
    language: noteCodeLanguage(code.getAttribute('class')) ?? 'php'
  }
}

function writeLanguage (element: HTMLElement, value: unknown): void {
  if (!value || typeof value !== 'object') return
  const language = (value as CodeLanguageValue).language
  if (!isNoteCodeLanguage(language)) return

  const code = codeNode(element)
  if (!code) return

  const classes = [`language-${language}`]
  if (!code.closest('pre')) classes.unshift('note-code')
  code.className = classes.join(' ')
}

export const codeLanguageEditor: IEditorElementDefinition = {
  id: 'code-language',
  title: 'Язык кода',
  width: '360px',
  match (target, content) {
    const code = target.closest('code')
    if (code instanceof HTMLElement && isNoteCode(code, content)) return code

    const block = target.closest('pre.note-code')
    return block instanceof HTMLElement && content.contains(block) ? block : null
  },
  read: readLanguage,
  apply: writeLanguage,
  valid (value) {
    return Boolean(
      value &&
      typeof value === 'object' &&
      isNoteCodeLanguage((value as CodeLanguageValue).language)
    )
  },
  component: CodeLanguageFields
}
