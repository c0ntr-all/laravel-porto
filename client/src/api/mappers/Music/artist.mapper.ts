import { IArtist, IArtistShort, IJsonApiResponse } from 'src/types'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { asRecords } from 'src/api/mappers/Music/helpers'
import { normalizeMusicTags } from 'src/api/mappers/Music/tag.mapper'

export function normalizeArtistShort(raw: Record<string, unknown>): IArtistShort {
  return {
    id: String(raw.id),
    name: String(raw.name ?? '')
  }
}

export function normalizeArtist(raw: Record<string, unknown>): IArtist {
  return {
    id: String(raw.id),
    name: String(raw.name ?? ''),
    description: raw.description == null ? null : String(raw.description),
    fix_note: raw.fix_note == null || raw.fix_note === '' ? null : String(raw.fix_note),
    path: raw.path == null ? '' : String(raw.path),
    image: String(raw.image ?? ''),
    created_at: raw.created_at ? String(raw.created_at) : undefined,
    plays_count: raw.plays_count == null ? undefined : Number(raw.plays_count),
    tags: normalizeMusicTags(raw.tags)
  }
}

export function normalizeArtistsShort(value: unknown): IArtistShort[] {
  return asRecords(value).map(normalizeArtistShort)
}

export function mapArtistResponse(response: IJsonApiResponse): IArtist {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Artist not found')
  }

  return normalizeArtist(raw)
}

export function mapArtistsResponse(response: IJsonApiResponse): IArtist[] {
  return mapResponse(response).map(normalizeArtist)
}
