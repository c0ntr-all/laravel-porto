import type { IEditorElementDefinition } from 'src/types'
import ImageSizeFields from 'src/components/client/Notes/editor/image/ImageSizeFields.vue'
import { isNoteImageSize, readImageSize, writeImageSize } from 'src/components/client/Notes/editor/image/imageSize'

export const imageSizeEditor: IEditorElementDefinition = {
  id: 'image-size',
  title: 'Размер изображения',
  width: '420px',
  match (target, content) {
    const image = target.closest('img')
    if (!(image instanceof HTMLImageElement) || !content.contains(image)) return null
    return image
  },
  read: readImageSize,
  apply: writeImageSize,
  valid: isNoteImageSize,
  component: ImageSizeFields
}
