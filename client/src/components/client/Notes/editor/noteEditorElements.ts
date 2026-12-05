import type { IEditorElementDefinition } from 'src/types'
import { imageSizeEditor } from 'src/components/client/Notes/editor/image/imageSizeEditor'
import { codeLanguageEditor } from 'src/components/client/Notes/editor/code/codeLanguageEditor'

/**
 * Редакторы элементов заметки. Двойной клик открывает первый подходящий.
 * Новый элемент: папка с полями и описанием, затем строка в этом списке.
 */
export const noteEditorElements: IEditorElementDefinition[] = [
  imageSizeEditor,
  codeLanguageEditor
]
