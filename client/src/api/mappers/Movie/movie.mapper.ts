import { IJsonApiResponse } from 'src/types'
import {
  IMovie,
  IMovieCountry,
  IMovieCredit,
  IMovieGenre,
  IMovieImport,
  IMovieFolder,
  IMoviePerson,
  IMovieProfession,
  IMovieEpisode,
  IMovieSeason,
  IMovieFranchise,
  IMovieFranchiseMovie,
  IPersonMovieCredit
} from 'src/types/Movie'
import { MovieTypeEnum } from 'src/enums/Movie/MovieTypeEnum'
import { MovieImportStatusEnum } from 'src/enums/Movie/MovieImportStatusEnum'
import { mapResponse } from 'src/utils/jsonApiMapper'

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

function asStrings(value: unknown): string[] {
  if (!Array.isArray(value)) {
    return []
  }

  return value
    .map(item => String(item ?? '').trim())
    .filter(Boolean)
}

function toUserRating(value: unknown): number | null {
  const parsed = toNullableNumber(value)

  if (parsed == null) {
    return null
  }

  const rating = Math.round(parsed)

  return rating >= 1 && rating <= 10 ? rating : null
}

function toNullableNumber(value: unknown): number | null {
  if (value === null || value === undefined || value === '') {
    return null
  }

  const parsed = Number(value)

  return Number.isFinite(parsed) ? parsed : null
}

function toNullableString(value: unknown): string | null {
  if (value === null || value === undefined || value === '') {
    return null
  }

  return String(value)
}

function normalizeMovieType(value: unknown): MovieTypeEnum {
  if (value === MovieTypeEnum.TV_SERIES || value === MovieTypeEnum.SHOW) {
    return value
  }

  return MovieTypeEnum.MOVIE
}

export function normalizeMovieGenre(raw: Record<string, unknown>): IMovieGenre {
  return {
    id: String(raw.id),
    kp_id: toNullableNumber(raw.kp_id),
    name: String(raw.name ?? ''),
    slug: String(raw.slug ?? '')
  }
}

export function normalizeMovieCountry(raw: Record<string, unknown>): IMovieCountry {
  return {
    id: String(raw.id),
    name: String(raw.name ?? ''),
    description: toNullableString(raw.description),
    image: toNullableString(raw.image)
  }
}

export function normalizeMovie(raw: Record<string, unknown>): IMovie {
  return {
    id: String(raw.id),
    kp_id: Number(raw.kp_id ?? 0),
    title: String(raw.title ?? ''),
    description: toNullableString(raw.description),
    short_description: toNullableString(raw.short_description),
    year: Number(raw.year ?? 0),
    type: normalizeMovieType(raw.type),
    cover: toNullableString(raw.cover),
    embed_link: toNullableString(raw.embed_link),
    kp_rating: toNullableNumber(raw.kp_rating),
    user_rating: toUserRating(raw.user_rating),
    kp_img: toNullableString(raw.kp_img),
    kp_imported_at: toNullableString(raw.kp_imported_at),
    created_at: toNullableString(raw.created_at),
    updated_at: toNullableString(raw.updated_at),
    genres: asRecords(raw.genres).map(normalizeMovieGenre),
    countries: asRecords(raw.countries).map(normalizeMovieCountry),
    actors_count: Number(raw.actors_count ?? 0),
    folder_slugs: asStrings(raw.folder_slugs),
    folder_ids: asStrings(raw.folder_ids),
    credits: asRecords(raw.credits).map(normalizeMovieCredit),
    seasons: asRecords(raw.seasons)
      .map(normalizeMovieSeason)
      .sort((left, right) => left.number - right.number),
    added_at: toNullableString(raw.added_at)
  }
}

export function normalizeMovieEpisode(raw: Record<string, unknown>): IMovieEpisode {
  return {
    id: String(raw.id),
    season_id: String(raw.season_id ?? ''),
    number: Number(raw.number ?? 0),
    name: toNullableString(raw.name),
    description: toNullableString(raw.description),
    air_date: toNullableString(raw.air_date),
    still: toNullableString(raw.still),
    still_preview: toNullableString(raw.still_preview),
    is_watched: Boolean(raw.is_watched),
    watched_at: toNullableString(raw.watched_at)
  }
}

export function normalizeMovieSeason(raw: Record<string, unknown>): IMovieSeason {
  return {
    id: String(raw.id),
    movie_id: String(raw.movie_id ?? ''),
    number: Number(raw.number ?? 0),
    name: toNullableString(raw.name),
    air_date: toNullableString(raw.air_date),
    episodes_count: toNullableNumber(raw.episodes_count),
    poster: toNullableString(raw.poster),
    poster_preview: toNullableString(raw.poster_preview),
    is_watched: Boolean(raw.is_watched),
    watched_at: toNullableString(raw.watched_at),
    episodes: asRecords(raw.episodes)
      .map(normalizeMovieEpisode)
      .sort((left, right) => left.number - right.number)
  }
}

export function mapMovieSeasonResponse(response: IJsonApiResponse): IMovieSeason {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Season not found')
  }

  return normalizeMovieSeason(raw)
}

export function mapMovieEpisodeResponse(response: IJsonApiResponse): IMovieEpisode {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Episode not found')
  }

  return normalizeMovieEpisode(raw)
}

export function seasonPosterUrl(season: Pick<IMovieSeason, 'poster' | 'poster_preview'>): string | undefined {
  return season.poster_preview || season.poster || undefined
}

export function episodeStillUrl(episode: Pick<IMovieEpisode, 'still' | 'still_preview'>): string | undefined {
  return episode.still_preview || episode.still || undefined
}

export function mapMoviesResponse(response: IJsonApiResponse): IMovie[] {
  return mapResponse(response).map(normalizeMovie)
}

export function mapMovieResponse(response: IJsonApiResponse): IMovie {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Movie not found')
  }

  return normalizeMovie(raw)
}

export function mapMovieCreditsResponse(response: IJsonApiResponse): IMovieCredit[] {
  return mapResponse(response).map(normalizeMovieCredit)
}

export function normalizeMovieFolder(raw: Record<string, unknown>): IMovieFolder {
  return {
    id: String(raw.id),
    user_id: Number(raw.user_id ?? 0),
    name: String(raw.name ?? ''),
    slug: toNullableString(raw.slug),
    is_system: Boolean(raw.is_system),
    movies_count: Number(raw.movies_count ?? 0),
    created_at: toNullableString(raw.created_at),
    updated_at: toNullableString(raw.updated_at)
  }
}

export function mapMovieFoldersResponse(response: IJsonApiResponse): IMovieFolder[] {
  return mapResponse(response).map(normalizeMovieFolder)
}

export function mapMovieFolderResponse(response: IJsonApiResponse): IMovieFolder {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Folder not found')
  }

  return normalizeMovieFolder(raw)
}

export function moviePosterUrl(movie: Pick<IMovie, 'cover' | 'kp_img'>): string | null {
  return movie.cover || movie.kp_img || null
}

export function normalizeMovieProfession(raw: Record<string, unknown>): IMovieProfession {
  return {
    id: String(raw.id),
    en_name: String(raw.en_name ?? ''),
    name: toNullableString(raw.name)
  }
}

export function normalizeMoviePersonCard(raw: Record<string, unknown>): IMovieCredit['person'] {
  return {
    id: String(raw.id),
    name: String(raw.name ?? ''),
    en_name: toNullableString(raw.en_name),
    photo: toNullableString(raw.photo)
  }
}

export function normalizeMovieCredit(raw: Record<string, unknown>): IMovieCredit {
  const personRaw = asRecord(raw.person) ?? { id: raw.person_id, name: raw.name }
  const professionRaw = asRecord(raw.profession) ?? {
    id: raw.profession_id,
    en_name: raw.profession_en_name,
    name: raw.profession_name
  }

  return {
    id: String(raw.id),
    description: toNullableString(raw.description),
    person: normalizeMoviePersonCard(personRaw),
    profession: normalizeMovieProfession(professionRaw)
  }
}

export function normalizePersonCreditMovie(raw: Record<string, unknown>): IMovie {
  return normalizeMovie(raw)
}

export function normalizePersonMovieCredit(raw: Record<string, unknown>): IPersonMovieCredit | null {
  const movieRaw = asRecord(raw.movie)
  const professionRaw = asRecord(raw.profession)

  if (!movieRaw || !professionRaw) {
    return null
  }

  return {
    id: String(raw.id),
    description: toNullableString(raw.description),
    movie: normalizePersonCreditMovie(movieRaw),
    profession: normalizeMovieProfession(professionRaw)
  }
}

export function normalizeMoviePerson(raw: Record<string, unknown>): IMoviePerson {
  const professionRaw = asRecord(raw.profession)

  return {
    id: String(raw.id),
    kp_id: Number(raw.kp_id ?? 0),
    name: String(raw.name ?? ''),
    en_name: toNullableString(raw.en_name),
    photo: toNullableString(raw.photo),
    profession: professionRaw ? normalizeMovieProfession(professionRaw) : null,
    professions: asRecords(raw.professions).map(normalizeMovieProfession),
    movies: asRecords(raw.movies).map(normalizeMovie),
    credits: asRecords(raw.credits)
      .map(normalizePersonMovieCredit)
      .filter((item): item is IPersonMovieCredit => Boolean(item))
  }
}

export function mapMoviePersonResponse(response: IJsonApiResponse): IMoviePerson {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Person not found')
  }

  return normalizeMoviePerson(raw)
}

export function mapMovieGenresResponse(response: IJsonApiResponse): IMovieGenre[] {
  return mapResponse(response).map(normalizeMovieGenre)
}

export function mapMovieGenreResponse(response: IJsonApiResponse): IMovieGenre {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Genre not found')
  }

  return normalizeMovieGenre(raw)
}

function asRecord(value: unknown): Record<string, unknown> | null {
  if (!value || typeof value !== 'object' || Array.isArray(value)) {
    return null
  }

  return value as Record<string, unknown>
}

function asBoolean(value: unknown): boolean | null {
  if (value === null || value === undefined || value === '') {
    return null
  }

  return Boolean(value)
}

function normalizeMovieImportStatus(value: unknown): MovieImportStatusEnum {
  if (value === MovieImportStatusEnum.COMPLETED || value === MovieImportStatusEnum.FAILED) {
    return value
  }

  return MovieImportStatusEnum.PENDING
}

export function normalizeMovieImport(raw: Record<string, unknown>): IMovieImport {
  const movieRaw = asRecord(raw.movie)

  return {
    id: String(raw.id),
    kp_id: Number(raw.kp_id ?? 0),
    movie_id: toNullableNumber(raw.movie_id),
    source_url: String(raw.source_url ?? ''),
    status: normalizeMovieImportStatus(raw.status),
    http_status: toNullableNumber(raw.http_status),
    was_created: asBoolean(raw.was_created),
    parsed_payload: asRecord(raw.parsed_payload),
    meta: asRecord(raw.meta),
    error_message: toNullableString(raw.error_message),
    started_at: toNullableString(raw.started_at),
    finished_at: toNullableString(raw.finished_at),
    duration_ms: toNullableNumber(raw.duration_ms),
    created_at: toNullableString(raw.created_at),
    movie: movieRaw ? normalizeMovie(movieRaw) : null
  }
}

export function mapMovieImportsResponse(response: IJsonApiResponse): IMovieImport[] {
  return mapResponse(response).map(normalizeMovieImport)
}

export function mapMovieImportResponse(response: IJsonApiResponse): IMovieImport {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Import not found')
  }

  return normalizeMovieImport(raw)
}

export function normalizeMovieFranchise(raw: Record<string, unknown>): IMovieFranchise {
  return {
    id: String(raw.id),
    created_by: toNullableNumber(raw.created_by),
    name: String(raw.name ?? ''),
    description: toNullableString(raw.description),
    image: toNullableString(raw.image),
    order: Number(raw.order ?? 0),
    created_at: toNullableString(raw.created_at),
    updated_at: toNullableString(raw.updated_at)
  }
}

export function normalizeMovieFranchiseMovie(raw: Record<string, unknown>): IMovieFranchiseMovie {
  return {
    ...normalizeMovie(raw),
    order: Number(raw.order ?? 0)
  }
}

export function mapMovieFranchisesResponse(response: IJsonApiResponse): IMovieFranchise[] {
  return mapResponse(response)
    .map(normalizeMovieFranchise)
    .sort((left, right) => left.order - right.order || left.name.localeCompare(right.name, 'ru'))
}

export function mapMovieFranchiseResponse(response: IJsonApiResponse): IMovieFranchise {
  const [raw] = mapResponse(response)

  if (!raw) {
    throw new Error('Franchise not found')
  }

  return normalizeMovieFranchise(raw)
}

export function mapMovieFranchiseMoviesResponse(response: IJsonApiResponse): IMovieFranchiseMovie[] {
  return mapResponse(response).map(normalizeMovieFranchiseMovie)
}

export function franchiseImageUrl(franchise: Pick<IMovieFranchise, 'image'>): string | null {
  return franchise.image || null
}
