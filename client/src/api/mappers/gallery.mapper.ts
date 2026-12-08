import { nanoid } from 'nanoid'
import { IJsonApiResponse } from 'src/types'
import { GalleryMediaKind, IGalleryAlbum, IGalleryBrowseThumb, IGalleryLibraryListing, IGalleryMediaItem, IUploadItem } from 'src/types/gallery'
import { ITag } from 'src/types/tag'
import { TagsModeEnum } from 'src/enums/upload/UploadStatusEnum'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { isGalleryVideo } from 'src/utils/gallery'

function asRecords(value: unknown): Record<string, unknown>[] {
  if (!value) {
    return []
  }

  if (Array.isArray(value)) {
    return value.filter((item): item is Record<string, unknown> => (
      Boolean(item) && typeof item === 'object'
    ))
  }

  if (typeof value === 'object') {
    return [value as Record<string, unknown>]
  }

  return []
}

function mediaFromRaw(raw: Record<string, unknown>): IGalleryMediaItem[] {
  const items: IGalleryMediaItem[] = []
  const seen = new Set<string>()

  for (const source of [raw.media, raw.images, raw.videos]) {
    for (const item of asRecords(source)) {
      const media = normalizeGalleryMedia(item)

      if (seen.has(media.id)) {
        continue
      }

      seen.add(media.id)
      items.push(media)
    }
  }

  return items
}

function resolveKind(raw: Record<string, unknown>): GalleryMediaKind {
  const attachmentType = String(raw.attachment_type ?? '')
  const rawType = String(raw.type ?? '')

  if (
    attachmentType === 'gallery_videos' ||
    rawType === 'video' ||
    rawType === 'gallery_videos'
  ) {
    return 'video'
  }

  return 'photo'
}

export function mapMediaItemToFormData(file: File): FormData {
  const formData = new FormData()
  formData.append('file', file)

  return formData
}

export function mapFileToUploadItem(file: File): IUploadItem {
  return {
    id: nanoid(),
    file,
    progress: 0,
    status: TagsModeEnum.PENDING
  }
}

export function normalizeGalleryMedia(raw: Record<string, unknown>): IGalleryMediaItem {
  const kind = resolveKind(raw)
  const attachmentType = String(raw.attachment_type ?? '')

  return {
    id: String(raw.id),
    type: kind,
    name: String(raw.name ?? raw.original_name ?? ''),
    description: raw.description == null ? null : String(raw.description),
    original_path: String(raw.original ?? raw.original_path ?? ''),
    original: String(raw.original ?? raw.original_path ?? ''),
    list_thumb_path: String(raw.list_thumb_path ?? ''),
    preview_thumb_path: String(raw.preview_thumb_path ?? raw.list_thumb_path ?? ''),
    attachment_type: attachmentType || (kind === 'video' ? 'gallery_videos' : 'gallery_images'),
    width: Number(raw.width ?? 0),
    height: Number(raw.height ?? 0),
    duration: raw.duration == null ? null : String(raw.duration),
    album_id: raw.album_id == null ? null : String(raw.album_id),
    saved_from_id: raw.saved_from_id == null || raw.saved_from_id === ''
      ? null
      : String(raw.saved_from_id),
    created_at: String(raw.created_at ?? ''),
    taken_at: raw.taken_at == null || raw.taken_at === '' ? null : String(raw.taken_at),
    thumb_status: raw.thumb_status == null ? 'ready' : String(raw.thumb_status),
    file_missing: Boolean(raw.file_missing),
    file_size: raw.file_size == null ? null : Number(raw.file_size),
    file_mtime: raw.file_mtime == null ? null : Number(raw.file_mtime),
    tags: asRecords(raw.tags).map(normalizeGalleryTag)
  }
}

export function normalizeGalleryTag(raw: Record<string, unknown>): ITag {
  return {
    id: String(raw.id),
    name: String(raw.name ?? ''),
    slug: String(raw.slug ?? ''),
    content: String(raw.description ?? raw.content ?? ''),
    created_at: String(raw.created_at ?? ''),
    updated_at: String(raw.updated_at ?? '')
  }
}

export function normalizeGalleryAlbum(
  raw: Record<string, unknown>,
  metaCount?: number
): IGalleryAlbum {
  const media = mediaFromRaw(raw)
  const systemCode = raw.system_code == null || raw.system_code === ''
    ? null
    : String(raw.system_code)
  const imagesCount = raw.images_count == null ? null : Number(raw.images_count)
  const videosCount = raw.videos_count == null ? null : Number(raw.videos_count)
  const counted = (imagesCount ?? 0) + (videosCount ?? 0)

  return {
    id: String(raw.id),
    name: String(raw.name ?? ''),
    image: String(raw.image ?? ''),
    description: raw.description == null ? null : String(raw.description),
    created_at: String(raw.created_at ?? ''),
    system_code: systemCode,
    is_system: Boolean(systemCode),
    media,
    images_count: imagesCount ?? media.filter(item => item.type !== 'video').length,
    videos_count: videosCount ?? media.filter(item => item.type === 'video').length,
    media_count: Number(
      raw.media_count ??
      (imagesCount != null || videosCount != null ? counted : undefined) ??
      metaCount ??
      media.length
    )
  }
}

export function mapGalleryAlbumsResponse(response: IJsonApiResponse): IGalleryAlbum[] {
  return mapResponse(response).map(item => normalizeGalleryAlbum(item))
}

export function mapGalleryAlbumResponse(response: IJsonApiResponse): IGalleryAlbum {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Album not found')
  }

  return normalizeGalleryAlbum(raw, response.meta?.count)
}

export function mapGalleryMediaUploadResponse(response: IJsonApiResponse): IGalleryMediaItem[] {
  return mapResponse(response).map(normalizeGalleryMedia)
}

export function countMediaByKind(media: IGalleryMediaItem[]): { photos: number; videos: number } {
  return media.reduce(
    (acc, item) => {
      if (isGalleryVideo(item)) {
        acc.videos += 1
      } else {
        acc.photos += 1
      }

      return acc
    },
    { photos: 0, videos: 0 }
  )
}

export function mapGalleryLibraryListing(payload: {
  data?: Record<string, unknown>
  meta?: Record<string, unknown>
}): IGalleryLibraryListing {
  const data = payload.data ?? {}
  const meta = payload.meta ?? {}

  return {
    path: String(data.path ?? ''),
    name: String(data.name ?? ''),
    breadcrumbs: asRecords(data.breadcrumbs).map(item => ({
      name: String(item.name ?? ''),
      path: String(item.path ?? '')
    })),
    folders: asRecords(data.folders).map(item => ({
      name: String(item.name ?? ''),
      path: String(item.path ?? '')
    })),
    files: asRecords(data.files).map(item => ({
      name: String(item.name ?? ''),
      path: String(item.path ?? ''),
      size: Number(item.size ?? 0),
      mtime: Number(item.mtime ?? 0),
      in_gallery: Boolean(item.in_gallery),
      file_missing: Boolean(item.file_missing),
      thumb_url: item.thumb_url == null || item.thumb_url === '' ? null : String(item.thumb_url)
    })),
    page: Number(meta.page ?? 1),
    per_page: Number(meta.per_page ?? 60),
    total: Number(meta.total ?? 0),
    last_page: Number(meta.last_page ?? 1)
  }
}

export function mapGalleryBrowseThumbs(payload: { data?: unknown }): IGalleryBrowseThumb[] {
  return asRecords(payload.data).map(item => ({
    path: String(item.path ?? ''),
    status: String(item.status ?? 'missing'),
    url: item.url == null || item.url === '' ? null : String(item.url)
  }))
}
