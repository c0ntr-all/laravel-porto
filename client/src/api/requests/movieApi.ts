import { api } from 'src/boot/axios'
import { IJsonApiResponse } from 'src/types'
import { IMovieListQuery, IMovieWriteDto } from 'src/types/Movie'
import { buildFilterForUrl } from 'src/utils/jsonapi'

export const movieApi = {
  async getMovies(query?: IMovieListQuery): Promise<IJsonApiResponse> {
    const filters = buildFilterForUrl({
      title: query?.title,
      search: query?.search,
      year: query?.year,
      type: query?.type,
      genre_id: query?.genre_id,
      country_id: query?.country_id
    })
    const response = await api.get(
      filters ? `v1/movie/movies?${filters}` : 'v1/movie/movies',
      {
        params: {
          include: 'genres,countries',
          ...(query?.sort ? { sort: query.sort } : {}),
          ...(query?.cursor ? { cursor: query.cursor } : {})
        }
      }
    )

    return response.data
  },

  async getMovie(id: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/movie/movies/${id}`, {
      params: {
        include: 'genres,countries,seasons.episodes'
      }
    })

    return response.data
  },

  async markSeasonWatched(id: string): Promise<IJsonApiResponse> {
    const response = await api.post(`v1/movie/seasons/${id}/watch`)

    return response.data
  },

  async unmarkSeasonWatched(id: string): Promise<IJsonApiResponse> {
    const response = await api.delete(`v1/movie/seasons/${id}/watch`)

    return response.data
  },

  async markEpisodeWatched(
    id: string,
    watchedAt?: string | null
  ): Promise<IJsonApiResponse> {
    const payload = watchedAt
      ? { watched_at: watchedAt }
      : undefined
    const response = await api.post(`v1/movie/episodes/${id}/watch`, payload)

    return response.data
  },

  async unmarkEpisodeWatched(id: string): Promise<IJsonApiResponse> {
    const response = await api.delete(`v1/movie/episodes/${id}/watch`)

    return response.data
  },

  async rateMovie(id: string, rate: number): Promise<IJsonApiResponse> {
    const response = await api.post(`v1/movie/movies/${id}/rate`, { rate })

    return response.data
  },

  async clearMovieRating(id: string): Promise<IJsonApiResponse> {
    const response = await api.delete(`v1/movie/movies/${id}/rate`)

    return response.data
  },

  async getMovieCredits(id: string): Promise<IJsonApiResponse> {
    const response = await api.get(`v1/movie/movies/${id}/credits`)

    return response.data
  },

  async createMovie(payload: IMovieWriteDto): Promise<IJsonApiResponse> {
    const response = await api.post('v1/movie/movies', payload)

    return response.data
  },

  async updateMovie(id: string, payload: IMovieWriteDto): Promise<IJsonApiResponse> {
    const response = await api.patch(`v1/movie/movies/${id}`, payload)

    return response.data
  },

  async deleteMovie(id: string): Promise<IJsonApiResponse> {
    const response = await api.delete(`v1/movie/movies/${id}`)

    return response.data
  }
}
