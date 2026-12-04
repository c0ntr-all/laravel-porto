import { api } from 'src/boot/axios'
import { IArtistListQuery, IJsonApiResponse } from 'src/types'
import { buildFilterForUrl } from 'src/utils/jsonapi'

export const artistApi = {
  async getArtists(query?: IArtistListQuery): Promise<IJsonApiResponse> {
    const filters = buildFilterForUrl({
      name: query?.name,
      tags: query?.tags,
      tags_match: query?.tags?.length ? query.tags_match : undefined,
      tags_nested: query?.tags?.length
        ? (query.tags_nested ? '1' : '0')
        : undefined,
      needs_fix: query?.needs_fix ? '1' : undefined
    })
    const response = await api.get(
      filters ? `v1/music/artists?${filters}` : 'v1/music/artists',
      {
        params: {
          include: 'tags',
          ...(query?.cursor ? { cursor: query.cursor } : {})
        }
      }
    )

    return response.data
  },
  async getSimilarArtists(id: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/music/artists/${id}/similar`, {
      params: { include: 'tags' }
    })

    return response.data
  },

  async getArtist(id: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/music/artists/${id}`)

    return response.data
  },

  async updateArtist(id: string, payload: {
    name?: string
    description?: string | null
    path?: string
    tags?: Array<string | number>
    image_file?: File | null
  }): Promise<IJsonApiResponse> {
    const formData = new FormData()
    formData.append('_method', 'PATCH')

    if (payload.name !== undefined) {
      formData.append('name', payload.name)
    }
    if (payload.description !== undefined) {
      formData.append('description', payload.description ?? '')
    }
    if (payload.path !== undefined) {
      formData.append('path', payload.path)
    }
    if (payload.tags !== undefined) {
      if (payload.tags.length === 0) {
        formData.append('tags', '')
      } else {
        payload.tags.forEach(tagId => {
          formData.append('tags[]', String(tagId))
        })
      }
    }
    if (payload.image_file) {
      formData.append('image_file', payload.image_file)
    }

    const response = await api.post(`v1/music/artists/${id}`, formData)

    return response.data
  },

  async getArtistTracks(
    id: string,
    query?: {
      cursor?: string | null
      rate?: number[]
      name?: string
      sort?: string
    }
  ): Promise<IJsonApiResponse> {
    const filters = buildFilterForUrl({
      rate: query?.rate,
      name: query?.name
    })
    const response = await api.get(
      filters
        ? `v1/music/artists/${id}/tracks?${filters}`
        : `v1/music/artists/${id}/tracks`,
      {
        params: {
          include: 'artists,album,tags',
          ...(query?.cursor ? { cursor: query.cursor } : {}),
          ...(query?.sort ? { sort: query.sort } : {})
        }
      }
    )

    return response.data
  },

  async getArtistAlbums(
    id: string,
    query?: {
      album_type_id?: string | number | null
      sort?: string
    }
  ): Promise<IJsonApiResponse> {
    const filters = buildFilterForUrl({
      album_type_id: query?.album_type_id ?? undefined
    })
    const response = await api.get(
      filters ? `v1/music/artists/${id}/albums?${filters}` : `v1/music/artists/${id}/albums`,
      {
        params: {
          include: 'artists,tags,versions,discs',
          sort: query?.sort ?? '-date'
        }
      }
    )

    return response.data
  }
}
