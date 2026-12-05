import { movieApi } from 'src/api/requests/movieApi'
import { mapMovieResponse } from 'src/api/mappers/Movie/movie.mapper'
import { PostContentTypeEnum } from 'src/enums/LifeLog/PostContentTypeEnum'
import { MovieTypeEnum } from 'src/enums/Movie/MovieTypeEnum'
import { useMovieStore } from 'src/stores/modules/movieStore'
import { usePostStore } from 'src/stores/modules/postStore'
import { IMovie, IMovieEpisode, IMovieSeason } from 'src/types/Movie'
import { ISeriesWatchProgress } from 'src/types/LifeLog/watch'
import { handleApiError } from 'src/utils/jsonapi'

export interface IMovieWatchLogItem {
  kind: 'item'
  movie: IMovie
  datetime: string
}

export interface IMovieWatchLogSeason {
  kind: 'season'
  movie: IMovie
  season: IMovieSeason
  datetime: string
}

export interface IMovieWatchLogEpisode {
  kind: 'episode'
  movie: IMovie
  season: IMovieSeason
  episode: IMovieEpisode
  datetime: string
}

export type IMovieWatchLogTarget =
  | IMovieWatchLogItem
  | IMovieWatchLogSeason
  | IMovieWatchLogEpisode

function episodeRange (
  season: IMovieSeason,
  episode?: IMovieEpisode
): ISeriesWatchProgress | null {
  if (!Number.isInteger(season.number) || season.number < 1) {
    return null
  }

  if (episode) {
    if (!Number.isInteger(episode.number) || episode.number < 1) {
      return null
    }

    return {
      season: season.number,
      episode_from: episode.number,
      episode_to: episode.number,
      episode_ids: [episode.id]
    }
  }

  const numbers = season.episodes
    .map(item => item.number)
    .filter(number => Number.isInteger(number) && number >= 1)

  if (!numbers.length) {
    return null
  }

  return {
    season: season.number,
    episode_from: Math.min(...numbers),
    episode_to: Math.max(...numbers),
    episode_ids: season.episodes.map(item => item.id)
  }
}

function needsSeasonDetails (movie: IMovie): boolean {
  if (movie.type !== MovieTypeEnum.TV_SERIES) {
    return false
  }

  if (!movie.seasons.length) {
    return true
  }

  return movie.seasons.some(season => (
    season.episodes.length === 0 && (season.episodes_count ?? 0) > 0
  ))
}

async function movieWithSeasons (movie: IMovie): Promise<IMovie> {
  if (!needsSeasonDetails(movie)) {
    return movie
  }

  const response = await movieApi.getMovie(movie.id)

  return mapMovieResponse(response)
}

function watchForTarget (
  target: IMovieWatchLogTarget,
  movie: IMovie
): ISeriesWatchProgress | null {
  if (target.kind === 'episode') {
    return episodeRange(target.season, target.episode)
  }

  if (target.kind === 'season') {
    return episodeRange(target.season)
  }

  if (movie.type !== MovieTypeEnum.TV_SERIES || movie.seasons.length !== 1) {
    return null
  }

  return episodeRange(movie.seasons[0])
}

async function markEpisodes (episodes: IMovieEpisode[], datetime: string): Promise<void> {
  if (!episodes.length) {
    return
  }

  await Promise.all(episodes.map(episode => movieApi.markEpisodeWatched(episode.id, datetime)))
}

async function markSeasons (seasons: IMovieSeason[]): Promise<void> {
  if (!seasons.length) {
    return
  }

  await Promise.all(seasons.map(season => movieApi.markSeasonWatched(season.id)))
}

async function persistSeriesProgress (
  movie: IMovie,
  seasons: IMovieSeason[],
  datetime: string,
  includeSeasons: boolean
): Promise<void> {
  const episodes = seasons.flatMap(season => season.episodes)

  await markEpisodes(episodes, datetime)

  if (includeSeasons) {
    await markSeasons(seasons)
  }

  useMovieStore().applyWatchedSeasons(movie.id, seasons.map(season => season.id))
}

export async function createMovieWatchPost (target: IMovieWatchLogTarget): Promise<void> {
  const movie = target.kind === 'item'
    ? await movieWithSeasons(target.movie)
    : target.movie
  const watch = watchForTarget(target, movie)
  const title = movie.title.trim().slice(0, 70)

  await usePostStore().createPost({
    title,
    content: '',
    content_type: PostContentTypeEnum.MOVIE,
    is_draft: false,
    tags: [],
    newTags: [],
    datetime: target.datetime,
    isNullTime: false,
    movie_id: Number(movie.id),
    started_at: null,
    watch
  }, [])

  try {
    if (target.kind === 'episode') {
      return
    }

    if (target.kind === 'season') {
      await persistSeriesProgress(movie, [target.season], target.datetime, false)
      return
    }

    if (movie.type === MovieTypeEnum.TV_SERIES) {
      await persistSeriesProgress(movie, movie.seasons, target.datetime, true)
    }
  } catch (error) {
    handleApiError(error)
  }
}
