import { createHighlighter, type BundledLanguage, type Highlighter } from 'shiki'
import { isNoteCodeLanguage, NOTE_CODE_LANGUAGES } from 'src/utils/Notes/noteCode'

export interface NoteCodeToken {
  content: string
  color?: string
}

const THEME = 'github-light'

let highlighterPromise: Promise<Highlighter> | null = null

function highlighter (): Promise<Highlighter> {
  highlighterPromise ??= createHighlighter({
    themes: [THEME],
    langs: NOTE_CODE_LANGUAGES.map(language => language.id)
  })

  return highlighterPromise
}

export function plainCodeLines (code: string): NoteCodeToken[][] {
  const rows = code.split('\n')
  if (!rows.length) return [[{ content: '' }]]
  return rows.map(row => [{ content: row }])
}

export async function highlightNoteCode (
  code: string,
  language: string | null
): Promise<NoteCodeToken[][]> {
  if (!isNoteCodeLanguage(language)) return plainCodeLines(code)

  try {
    const engine = await highlighter()
    const result = engine.codeToTokens(code, {
      lang: language as BundledLanguage,
      theme: THEME
    })

    return result.tokens.map(line => line.map(token => ({
      content: token.content,
      color: token.color
    })))
  } catch {
    return plainCodeLines(code)
  }
}
