import { MovieTypeEnum } from 'src/enums/Movie/MovieTypeEnum'

export interface IMovieGenre {
  id: string
  kp_id: number | null
  name: string
  slug: string
}

export interface IMovieCountry {
  id: string
  name: string
  description: string | null
  image: string | null
}

import { IMovieCredit } from './person'
import { IMovieSeason } from './season'

export interface IMovie {
  id: string
  kp_id: number
  title: string
  description: string | null
  short_description: string | null
  year: number
  type: MovieTypeEnum
  cover: string | null
  embed_link: string | null
  kp_rating: number | null
  user_rating: number | null
  kp_img: string | null
  kp_imported_at: string | null
  created_at: string | null
  updated_at: string | null
  genres: IMovieGenre[]
  countries: IMovieCountry[]
  actors_count: number
  folder_slugs: string[]
  folder_ids: string[]
  credits: IMovieCredit[]
  seasons: IMovieSeason[]
  added_at?: string | null
}

export interface IMovieListQuery {
  title?: string
  search?: string
  year?: number | Array<string | number>
  type?: MovieTypeEnum
  genre_id?: Array<string | number>
  country_id?: Array<string | number>
  sort?: string
  cursor?: string | null
}

export interface IMovieWriteDto {
  kp_id: number
  title: string
  year: number
  type: MovieTypeEnum
  description?: string | null
  short_description?: string | null
  cover?: string | null
  embed_link?: string | null
  kp_rating?: number | null
  kp_img?: string | null
  genre_ids?: number[]
}

export interface IMovieGenreWriteDto {
  name: string
  slug?: string | null
  kp_id?: number | null
}
