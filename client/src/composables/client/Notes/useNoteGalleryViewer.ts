import { ref } from 'vue'
import { Notify } from 'quasar'
import { galleryApi } from 'src/api/requests/galleryApi'
import { normalizeGalleryMedia } from 'src/api/mappers/gallery.mapper'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { primeGalleryPhoto } from 'src/composables/client/Gallery/useGalleryViewerPreload'
import { noteGalleryImageKeys } from 'src/utils/Notes/noteGalleryImage'
import { IGalleryMediaItem } from 'src/types/gallery'

export function useNoteGalleryViewer () {
  const open = ref(false)
  const opening = ref(false)
  const currentSlideId = ref('')
  const slides = ref<IGalleryMediaItem[]>([])
  const cache = new Map<string, IGalleryMediaItem>()

  async function show (content: string, galleryId: string | null): Promise<void> {
    if (opening.value) return

    if (!galleryId) {
      Notify.create({ type: 'warning', message: 'Изображение не из галереи' })
      return
    }

    opening.value = true

    try {
      const keys = noteGalleryImageKeys(content)
      const ordered = keys.includes(galleryId) ? keys : [galleryId, ...keys]
      const loaded = await Promise.all(ordered.map(loadImage))
      const next: IGalleryMediaItem[] = []
      const seen = new Set<string>()

      loaded.forEach((item) => {
        if (!item || seen.has(item.id)) return
        seen.add(item.id)
        next.push(item)
      })

      const current = cache.get(galleryId)
      if (!current) {
        Notify.create({ type: 'warning', message: 'Изображение не найдено в галерее' })
        return
      }

      await primeGalleryPhoto(current)
      slides.value = next
      currentSlideId.value = current.id
      open.value = true
    } finally {
      opening.value = false
    }
  }

  async function loadImage (key: string): Promise<IGalleryMediaItem | null> {
    const cached = cache.get(key)
    if (cached) return cached

    try {
      const response = await galleryApi.getImage(key)
      const [raw] = mapResponse(response)
      if (!raw) return null

      const item = normalizeGalleryMedia(raw)
      cache.set(key, item)
      cache.set(item.id, item)
      return item
    } catch {
      return null
    }
  }

  return {
    open,
    currentSlideId,
    slides,
    show
  }
}
