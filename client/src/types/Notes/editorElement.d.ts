import type { Component } from 'vue'

/**
 * Редактор одного элемента заметки.
 * Хост открывает его по двойному клику и сам рисует модалку
 * (заголовок, «Отмена», «Применить»). Компонент — только поля и v-model.
 * Чтобы добавить элемент: match / read / apply / valid + компонент полей,
 * затем одна строка в реестре редакторов заметки.
 */
export interface IEditorElementDefinition {
  id: string
  title: string
  width?: string
  match (target: Element, content: HTMLElement): HTMLElement | null
  read (element: HTMLElement): unknown
  apply (element: HTMLElement, value: unknown): void
  valid (value: unknown): boolean
  component: Component
}

export interface INoteImageSize {
  width: number | null
  height: number | null
}
