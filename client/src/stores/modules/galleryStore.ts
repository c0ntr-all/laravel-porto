import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { handleApiError, handleApiSuccess } from 'src/utils/jsonapi'
import { extractCursorFromResponse, hasMoreFromResponse } from 'src/utils/apiQuery'
import { mergeById } from 'src/utils/collection'
import { IJsonApiResponse } from 'src/types'
import { galleryApi } from 'src/api/requests/galleryApi'
import {
  mapGalleryAlbumResponse,
  mapGalleryAlbumsResponse,
  mapGalleryMediaUploadResponse,
  normalizeGalleryMedia
} from 'src/api/mappers/gallery.mapper'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { GalleryMediaFilter, GalleryMediaKind, IGalleryAlbum, IGalleryAlbumCreateDto, IGalleryAlbumUpdateDto, IGalleryMediaItem, IGalleryTagsSyncPayload, IUploadItem } from 'src/types/gallery'
import { ITag } from 'src/types/tag'
import {
  GALLERY_MEDIA_PAGE_SIZE,
  galleryUploadUrl,
  getMediaOriginId,
  isGalleryVideo,
  isVideoFile,
  resolveMediaKind,
  toAlbumCoverValue
} from 'src/utils/gallery'

function uniqueMedia(
  current: IGalleryMediaItem[],
  incoming: IGalleryMediaItem[]
): IGalleryMediaItem[] {
  const seen = new Set(current.map(item => item.id))

  return incoming.filter(item => {
    if (seen.has(item.id)) {
      return false
    }

    seen.add(item.id)

    return true
  })
}

export const useGalleryStore = defineStore('gallery', () => {
  const albums = ref<IGalleryAlbum[]>([])
  const album = ref<IGalleryAlbum | null>(null)
  const isAlbumsLoading = ref(false)
  const isAlbumLoading = ref(false)
  const isMediaLoading = ref(false)
  const isMediaLoadingMore = ref(false)
  const mediaCursor = ref<string | null>(null)
  const mediaHasMore = ref(false)
  let mediaToken = 0
  let mediaSort: 'asc' | 'desc' = 'desc'
  let mediaType: GalleryMediaFilter = 'all'
  const isUploading = ref(false)
  const isSaving = ref(false)
  const isSavingMedia = ref(false)
  const saveAlbum = ref<IGalleryAlbum | null>(null)
  const extraSavedOriginIds = ref<Set<string>>(new Set())
  const error = ref<string | null>(null)

  const media = computed(() => album.value?.media ?? [])

  const savedOriginIds = computed(() => {
    const ids = new Set(extraSavedOriginIds.value)
    const items = saveAlbum.value?.media ?? []

    for (const item of items) {
      ids.add(item.id)

      if (item.saved_from_id) {
        ids.add(item.saved_from_id)
      }
    }

    return ids
  })

  function rememberSavedOrigin(id: string): void {
    const next = new Set(extraSavedOriginIds.value)
    next.add(id)
    extraSavedOriginIds.value = next
  }

  function mergeAlbum(current: IGalleryAlbum, incoming: IGalleryAlbum): IGalleryAlbum {
    return {
      ...current,
      ...incoming,
      media: incoming.media.length ? incoming.media : current.media,
      images_count: incoming.media.length ? incoming.images_count : current.images_count,
      videos_count: incoming.media.length ? incoming.videos_count : current.videos_count,
      media_count: incoming.media.length ? incoming.media_count : current.media_count
    }
  }

  function upsertAlbum(incoming: IGalleryAlbum): void {
    if (album.value?.id === incoming.id) {
      album.value = mergeAlbum(album.value, incoming)
    }

    const index = albums.value.findIndex(item => item.id === incoming.id)

    if (index === -1) {
      albums.value = [incoming, ...albums.value]
      return
    }

    albums.value.splice(index, 1, mergeAlbum(albums.value[index] as IGalleryAlbum, incoming))
  }

  function addMedia(items: IGalleryMediaItem[]): void {
    if (!album.value || items.length === 0) {
      return
    }

    const appended = uniqueMedia(album.value.media, items)

    if (!appended.length) {
      return
    }

    const photos = appended.filter(item => !isGalleryVideo(item)).length
    album.value = {
      ...album.value,
      media: [...album.value.media, ...appended],
      images_count: album.value.images_count + photos,
      videos_count: album.value.videos_count + (appended.length - photos),
      media_count: album.value.media_count + appended.length
    }

    upsertAlbum(album.value)
  }

  function isMediaSaved(item: {
    id: string | number
    album_id?: string | null
    saved_from_id?: string | null
  }): boolean {
    if (album.value?.system_code === 'save') {
      return true
    }

    if (item.saved_from_id) {
      return true
    }

    if (saveAlbum.value && item.album_id && item.album_id === saveAlbum.value.id) {
      return true
    }

    return savedOriginIds.value.has(getMediaOriginId(item))
  }

  async function ensureSaveAlbum(): Promise<IGalleryAlbum | null> {
    if (album.value?.system_code === 'save') {
      saveAlbum.value = album.value
      return saveAlbum.value
    }

    if (saveAlbum.value) {
      return saveAlbum.value
    }

    if (!albums.value.length) {
      await getAlbums()
    }

    const listed = albums.value.find(item => item.system_code === 'save')

    if (!listed) {
      return null
    }

    try {
      const response = await galleryApi.getAlbum(listed.id)
      saveAlbum.value = mapGalleryAlbumResponse(response)

      return saveAlbum.value
    } catch (err) {
      handleApiError(err)
      return null
    }
  }

  async function saveMediaToSaveAlbum(item: IGalleryMediaItem): Promise<boolean> {
    if (isMediaSaved(item)) {
      return true
    }

    isSavingMedia.value = true

    try {
      const response = isGalleryVideo(item)
        ? await galleryApi.saveVideo(item.id)
        : await galleryApi.saveImage(item.id)
      const mapped = mapGalleryMediaUploadResponse(response)
      const copy = mapped[0]

      rememberSavedOrigin(getMediaOriginId(item))

      if (copy) {
        rememberSavedOrigin(copy.id)

        if (copy.saved_from_id) {
          rememberSavedOrigin(copy.saved_from_id)
        }
      }

      if (copy && saveAlbum.value) {
        const appended = uniqueMedia(saveAlbum.value.media, [copy])

        if (appended.length) {
          saveAlbum.value = {
            ...saveAlbum.value,
            media: [...saveAlbum.value.media, ...appended],
            images_count: saveAlbum.value.images_count + appended.filter(item => !isGalleryVideo(item)).length,
            videos_count: saveAlbum.value.videos_count + appended.filter(item => isGalleryVideo(item)).length,
            media_count: saveAlbum.value.media_count + appended.length
          }
        }
      } else if (copy) {
        const video = isGalleryVideo(copy)
        saveAlbum.value = {
          id: copy.album_id || 'save',
          name: 'Save',
          image: '',
          description: null,
          created_at: '',
          system_code: 'save',
          is_system: true,
          media: [copy],
          images_count: video ? 0 : 1,
          videos_count: video ? 1 : 0,
          media_count: 1
        }
      }

      handleApiSuccess(response)

      return true
    } catch (err) {
      handleApiError(err)
      return false
    } finally {
      isSavingMedia.value = false
    }
  }

  function patchMediaItem(incoming: IGalleryMediaItem): void {
    const apply = (current: IGalleryAlbum): IGalleryAlbum => ({
      ...current,
      media: current.media.map(item => (
        item.id === incoming.id ? { ...item, ...incoming } : item
      ))
    })

    if (album.value?.media.some(item => item.id === incoming.id)) {
      album.value = apply(album.value)
      upsertAlbum(album.value)
    }

    if (saveAlbum.value?.media.some(item => item.id === incoming.id)) {
      saveAlbum.value = apply(saveAlbum.value)
    }
  }

  async function syncMediaTags(
    item: { id: string | number; type?: string; attachment_type?: string },
    tags: ITag[],
    newTagNames: string[] = []
  ): Promise<ITag[]> {
    const payload: IGalleryTagsSyncPayload = {
      tags: tags
        .map(tag => Number(tag.id))
        .filter(id => Number.isInteger(id) && id > 0)
    }

    if (newTagNames.length) {
      payload.new_tags = newTagNames
    }

    try {
      const response = isGalleryVideo(item)
        ? await galleryApi.syncVideoTags(String(item.id), payload)
        : await galleryApi.syncImageTags(String(item.id), payload)
      const mapped = mapGalleryMediaUploadResponse(response)[0]

      if (mapped) {
        patchMediaItem(mapped)

        return mapped.tags
      }

      return []
    } catch (err) {
      handleApiError(err)
      throw err
    }
  }

  function removeMedia(id: string): void {
    const apply = (current: IGalleryAlbum): IGalleryAlbum => {
      const removed = current.media.filter(item => item.id === id)
      const next = current.media.filter(item => item.id !== id)

      if (removed.length === 0) {
        return current
      }

      const removedPhotos = removed.filter(item => !isGalleryVideo(item)).length
      const removedVideos = removed.length - removedPhotos

      return {
        ...current,
        media: next,
        images_count: Math.max(0, current.images_count - removedPhotos),
        videos_count: Math.max(0, current.videos_count - removedVideos),
        media_count: Math.max(0, current.media_count - removed.length)
      }
    }

    if (album.value?.media.some(item => item.id === id)) {
      album.value = apply(album.value)
      upsertAlbum(album.value)
    }

    if (saveAlbum.value?.media.some(item => item.id === id)) {
      saveAlbum.value = apply(saveAlbum.value)
    }
  }

  async function updateMediaDescription(
    item: { id: string | number; type?: string; attachment_type?: string },
    description: string | null
  ): Promise<void> {
    const id = String(item.id)
    const current = album.value?.media.find(mediaItem => mediaItem.id === id) ??
      saveAlbum.value?.media.find(mediaItem => mediaItem.id === id)
    const previous = current?.description ?? null

    if (current) {
      patchMediaItem({ ...current, description })
    }

    try {
      const response = isGalleryVideo(item)
        ? await galleryApi.updateVideo(id, { description })
        : await galleryApi.updateImage(id, { description })
      const mapped = mapGalleryMediaUploadResponse(response)[0]

      if (current && mapped) {
        patchMediaItem({
          ...current,
          ...mapped,
          description: mapped.description ?? description,
          tags: mapped.tags.length ? mapped.tags : current.tags
        })
      }
    } catch (err) {
      if (current) {
        patchMediaItem({ ...current, description: previous })
      }

      handleApiError(err)
      throw err
    }
  }

  async function deleteMedia(item: {
    id: string | number
    type?: string
    attachment_type?: string
  }): Promise<boolean> {
    const id = String(item.id)

    try {
      const response = isGalleryVideo(item)
        ? await galleryApi.deleteVideo(id)
        : await galleryApi.deleteImage(id, album.value?.id)

      const removed = (response.meta as { removed?: string } | undefined)?.removed

      if (removed === 'detached' && album.value) {
        const currentItem = album.value.media.find(mediaItem => mediaItem.id === id)
        const photo = currentItem && !isGalleryVideo(currentItem)
        album.value = {
          ...album.value,
          media: album.value.media.filter(mediaItem => mediaItem.id !== id),
          images_count: Math.max(0, album.value.images_count - (photo ? 1 : 0)),
          videos_count: Math.max(0, album.value.videos_count - (currentItem && !photo ? 1 : 0)),
          media_count: Math.max(0, album.value.media_count - 1)
        }
        upsertAlbum(album.value)
      } else {
        removeMedia(id)
      }
      handleApiSuccess(response)

      return true
    } catch (err) {
      handleApiError(err)
      return false
    }
  }

  async function getAlbums(): Promise<void> {
    isAlbumsLoading.value = true
    error.value = null

    try {
      const response = await galleryApi.getAlbums()
      albums.value = mapGalleryAlbumsResponse(response)
    } catch (err) {
      error.value = err instanceof Error ? err.message : 'Failed to load albums'
      handleApiError(err)
    } finally {
      isAlbumsLoading.value = false
    }
  }

  async function getAlbum(id: string, include?: string): Promise<IGalleryAlbum | null> {
    if (album.value?.id !== id) {
      album.value = null
    }

    isAlbumLoading.value = true
    error.value = null

    try {
      const response = await galleryApi.getAlbum(id, include)
      album.value = mapGalleryAlbumResponse(response)
      upsertAlbum(album.value)

      return album.value
    } catch (err) {
      error.value = err instanceof Error ? err.message : 'Failed to load album'
      handleApiError(err)
      return null
    } finally {
      isAlbumLoading.value = false
    }
  }

  async function openAlbum(id: string): Promise<void> {
    mediaSort = 'desc'
    mediaType = 'all'
    mediaCursor.value = null
    mediaHasMore.value = false
    const loaded = await getAlbum(id, 'user')
    if (!loaded || album.value?.id !== id) return
    await loadAlbumMedia(false)
  }

  async function loadAlbumMedia(
    append = false,
    query?: { sort?: 'asc' | 'desc', type?: GalleryMediaFilter }
  ): Promise<void> {
    const currentId = album.value?.id
    if (!currentId) return

    if (query?.sort) mediaSort = query.sort
    if (query?.type) mediaType = query.type

    if (append) {
      if (!mediaHasMore.value || isMediaLoading.value || isMediaLoadingMore.value || !mediaCursor.value) {
        return
      }

      isMediaLoadingMore.value = true
    } else {
      mediaToken += 1
      isMediaLoading.value = true
      isMediaLoadingMore.value = false
    }

    const token = mediaToken

    try {
      const response = await galleryApi.listAlbumMedia(currentId, {
        cursor: append ? mediaCursor.value : null,
        perPage: GALLERY_MEDIA_PAGE_SIZE,
        sort: mediaSort,
        type: mediaType
      })

      const current = album.value
      if (token !== mediaToken || !current || current.id !== currentId) return

      const items = mapResponse(response).map(normalizeGalleryMedia)
      album.value = {
        ...current,
        media: append ? mergeById(current.media, items) : items
      }
      mediaCursor.value = extractCursorFromResponse(response)
      mediaHasMore.value = hasMoreFromResponse(response)
      upsertAlbum(album.value)
    } catch (err) {
      if (token !== mediaToken) return
      handleApiError(err)
    } finally {
      if (token === mediaToken) {
        isMediaLoading.value = false
        isMediaLoadingMore.value = false
      }
    }
  }

  async function uploadFiles(url: string, items: IUploadItem[]) {
    try {
      const result = []
      for (const item of items) {
        if (item.status === 'done' || item.status === 'finished' || item.status === 'canceled') {
          continue
        }

        const responseData: IJsonApiResponse = await galleryApi.upload(
          url,
          item.file,
          (progress: number): void => { item.progress = progress }
        )
        const mappedResponse = mapGalleryMediaUploadResponse(responseData)

        result.push(mappedResponse[0])

        handleApiSuccess(responseData)
      }

      return result
    } catch (err: any) {
      const message = err.message ?? 'Ошибка создания'
      error.value = message
      throw new Error(message)
    }
  }

  async function uploadDeviceFiles(items: IUploadItem[]): Promise<IGalleryMediaItem[]> {
    if (!album.value) {
      return []
    }

    isUploading.value = true
    const uploaded: IGalleryMediaItem[] = []

    try {
      for (const item of items) {
        if (item.status === 'done' || item.status === 'finished' || item.status === 'canceled') {
          continue
        }

        item.status = 'uploading'
        item.error = undefined

        try {
          const kind: GalleryMediaKind = isVideoFile(item.file) ? 'video' : 'photo'
          const response = await galleryApi.upload(
            galleryUploadUrl(album.value.id, kind, 'device'),
            item.file,
            (progress: number) => { item.progress = progress }
          )
          const mapped = mapGalleryMediaUploadResponse(response)

          item.status = 'finished'
          item.progress = 100
          uploaded.push(...mapped)
          handleApiSuccess(response)
        } catch (err) {
          item.status = 'error'
          item.error = err instanceof Error ? err.message : 'Upload failed'
          handleApiError(err)
        }
      }

      addMedia(uploaded)

      return uploaded
    } finally {
      isUploading.value = false
    }
  }

  async function uploadFromWeb(
    link: string,
    kind?: GalleryMediaKind
  ): Promise<IGalleryMediaItem[]> {
    if (!album.value) {
      return []
    }

    isUploading.value = true

    try {
      const resolvedKind = kind ?? resolveMediaKind(link)
      const response = await galleryApi.uploadFromLink(
        galleryUploadUrl(album.value.id, resolvedKind, 'web'),
        link.trim()
      )
      const mapped = mapGalleryMediaUploadResponse(response)

      addMedia(mapped)
      handleApiSuccess(response)

      return mapped
    } catch (err) {
      handleApiError(err)
      throw err
    } finally {
      isUploading.value = false
    }
  }

  async function uploadFromWindows(paths: string[], targetAlbumId?: string): Promise<IGalleryMediaItem[]> {
    const albumId = targetAlbumId ?? album.value?.id

    if (!albumId || paths.length === 0) {
      return []
    }

    isUploading.value = true
    const uploaded: IGalleryMediaItem[] = []

    try {
      const groups: Record<GalleryMediaKind, string[]> = {
        photo: [],
        video: []
      }

      for (const path of paths) {
        groups[resolveMediaKind(path)].push(path)
      }

      for (const kind of ['photo', 'video'] as GalleryMediaKind[]) {
        if (!groups[kind].length) {
          continue
        }

        const response = await galleryApi.uploadFromPaths(
          galleryUploadUrl(albumId, kind, 'windows'),
          groups[kind]
        )
        const mapped = mapGalleryMediaUploadResponse(response)

        uploaded.push(...mapped)
        handleApiSuccess(response)
      }

      if (album.value?.id === albumId) {
        addMedia(uploaded)
      }

      return uploaded
    } catch (err) {
      handleApiError(err)
      throw err
    } finally {
      isUploading.value = false
    }
  }

  async function createAlbum(payload: IGalleryAlbumCreateDto): Promise<IGalleryAlbum | null> {
    isSaving.value = true

    try {
      const response = await galleryApi.createAlbum({
        name: payload.name.trim(),
        description: payload.description?.trim() || null
      })
      const created = mapGalleryAlbumResponse(response)

      albums.value = [created, ...albums.value.filter(item => item.id !== created.id)]
      handleApiSuccess(response)

      return created
    } catch (err) {
      handleApiError(err)
      return null
    } finally {
      isSaving.value = false
    }
  }

  async function updateAlbum(
    payload: IGalleryAlbumUpdateDto,
    options?: { silent?: boolean }
  ): Promise<IGalleryAlbum | null> {
    if (!album.value) {
      return null
    }

    if (!options?.silent) {
      isSaving.value = true
    }

    const previous = album.value

    album.value = {
      ...previous,
      name: payload.name ?? previous.name,
      description: payload.description !== undefined
        ? payload.description
        : previous.description,
      image: payload.image ?? previous.image,
      media: previous.media,
      media_count: previous.media_count
    }

    try {
      const response = await galleryApi.updateAlbum(previous.id, payload)
      const updated = mapGalleryAlbumResponse(response)

      upsertAlbum(updated)

      if (!options?.silent) {
        handleApiSuccess(response)
      }

      return updated
    } catch (err) {
      album.value = previous
      handleApiError(err)
      throw err
    } finally {
      if (!options?.silent) {
        isSaving.value = false
      }
    }
  }

  async function updateCoverFromMedia(item: IGalleryMediaItem): Promise<void> {
    const cover = toAlbumCoverValue(item.list_thumb_path || item.original_path)

    if (!cover) {
      return
    }

    await updateAlbum({ image: cover })
  }

  async function updateCoverFromFile(file: File): Promise<void> {
    if (!album.value) {
      return
    }

    isUploading.value = true

    try {
      const response = await galleryApi.upload(
        galleryUploadUrl(album.value.id, 'photo', 'device'),
        file,
        () => undefined
      )
      const mapped = mapGalleryMediaUploadResponse(response)

      addMedia(mapped)

      if (mapped[0]) {
        await updateCoverFromMedia(mapped[0])
      }
    } catch (err) {
      handleApiError(err)
      throw err
    } finally {
      isUploading.value = false
    }
  }

  return {
    albums,
    album,
    saveAlbum,
    media,
    isAlbumsLoading,
    isAlbumLoading,
    isMediaLoading,
    isMediaLoadingMore,
    mediaHasMore,
    isUploading,
    isSaving,
    isSavingMedia,
    error,
    getAlbums,
    getAlbum,
    openAlbum,
    loadAlbumMedia,
    addMedia,
    createAlbum,
    updateAlbum,
    updateCoverFromMedia,
    updateCoverFromFile,
    ensureSaveAlbum,
    isMediaSaved,
    saveMediaToSaveAlbum,
    syncMediaTags,
    updateMediaDescription,
    deleteMedia,
    uploadFiles,
    uploadDeviceFiles,
    uploadFromWeb,
    uploadFromWindows
  }
})
