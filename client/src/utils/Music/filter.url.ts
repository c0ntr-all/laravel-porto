import { LocationQuery, LocationQueryRaw } from 'vue-router'
import type { TrackSortField } from 'src/stores/modules/musicCatalogStore'
import {
  MUSIC_FILTER_QUERY_KEYS,
  MUSIC_FILTER_QUERY_KEY_SET
} from 'src/constants/Music/filterQuery'

export interface MusicArtistsFilterQuery {
  name: string
  tags: string[]
  tagsMatch: 'and' | 'or'
  tagsNested: boolean
}

export interface MusicTracksFilterQuery extends MusicArtistsFilterQuery {
  rates: number[]
  sortField: TrackSortField
  sortDesc: boolean
}

const DEFAULT_ARTISTS_FILTER: MusicArtistsFilterQuery = {
  name: '',
  tags: [],
  tagsMatch: 'or',
  tagsNested: true
}

const DEFAULT_TRACKS_FILTER: MusicTracksFilterQuery = {
  ...DEFAULT_ARTISTS_FILTER,
  rates: [],
  sortField: 'created_at',
  sortDesc: true
}

const SORT_FIELDS = new Set<TrackSortField>(['created_at', 'name', 'rate'])

function getQueryValue (query: LocationQuery, key: string): string | null {
  const value = query[key]

  if (Array.isArray(value)) {
    return value[0] ?? null
  }

  return value ?? null
}

function parseCsv (value: string | null): string[] {
  if (!value) {
    return []
  }

  return value
    .split(',')
    .map(item => item.trim())
    .filter(Boolean)
}

function parseTagsMatch (value: string | null): 'and' | 'or' {
  return value === 'and' ? 'and' : 'or'
}

function parseTagsNested (value: string | null, fallback: boolean): boolean {
  if (value === null) {
    return fallback
  }

  return value !== '0' && value !== 'false'
}

function parseRates (value: string | null): number[] {
  return parseCsv(value)
    .map(item => Number(item))
    .filter(item => Number.isInteger(item) && item >= 1 && item <= 5)
}

function parseSort (value: string | null): Pick<MusicTracksFilterQuery, 'sortField' | 'sortDesc'> {
  if (!value) {
    return {
      sortField: DEFAULT_TRACKS_FILTER.sortField,
      sortDesc: DEFAULT_TRACKS_FILTER.sortDesc
    }
  }

  const sortDesc = value.startsWith('-')
  const field = (sortDesc ? value.slice(1) : value) as TrackSortField

  if (!SORT_FIELDS.has(field)) {
    return {
      sortField: DEFAULT_TRACKS_FILTER.sortField,
      sortDesc: DEFAULT_TRACKS_FILTER.sortDesc
    }
  }

  return { sortField: field, sortDesc }
}

export function createEmptyArtistsFilter (): MusicArtistsFilterQuery {
  return {
    ...DEFAULT_ARTISTS_FILTER,
    tags: []
  }
}

export function createEmptyTracksFilter (): MusicTracksFilterQuery {
  return {
    ...DEFAULT_TRACKS_FILTER,
    tags: [],
    rates: []
  }
}

export function hasMusicFilterQuery (query: LocationQuery): boolean {
  return Object.keys(query).some(key => MUSIC_FILTER_QUERY_KEY_SET.has(key))
}

export function parseArtistsFilterFromQuery (query: LocationQuery): MusicArtistsFilterQuery {
  return {
    name: getQueryValue(query, MUSIC_FILTER_QUERY_KEYS.search)?.trim() ?? '',
    tags: parseCsv(getQueryValue(query, MUSIC_FILTER_QUERY_KEYS.tags)),
    tagsMatch: parseTagsMatch(getQueryValue(query, MUSIC_FILTER_QUERY_KEYS.tagsMatch)),
    tagsNested: parseTagsNested(
      getQueryValue(query, MUSIC_FILTER_QUERY_KEYS.tagsNested),
      DEFAULT_ARTISTS_FILTER.tagsNested
    )
  }
}

export function parseTracksFilterFromQuery (query: LocationQuery): MusicTracksFilterQuery {
  const sort = parseSort(getQueryValue(query, MUSIC_FILTER_QUERY_KEYS.sort))

  return {
    ...parseArtistsFilterFromQuery(query),
    rates: parseRates(getQueryValue(query, MUSIC_FILTER_QUERY_KEYS.rates)),
    sortField: sort.sortField,
    sortDesc: sort.sortDesc
  }
}

export function serializeArtistsFilterToQuery (
  filter: MusicArtistsFilterQuery
): Record<string, string> {
  const query: Record<string, string> = {}
  const search = filter.name.trim()

  if (search) {
    query[MUSIC_FILTER_QUERY_KEYS.search] = search
  }

  if (filter.tags.length) {
    query[MUSIC_FILTER_QUERY_KEYS.tags] = filter.tags.join(',')
  }

  if (filter.tags.length && filter.tagsMatch !== DEFAULT_ARTISTS_FILTER.tagsMatch) {
    query[MUSIC_FILTER_QUERY_KEYS.tagsMatch] = filter.tagsMatch
  }

  if (filter.tags.length && filter.tagsNested !== DEFAULT_ARTISTS_FILTER.tagsNested) {
    query[MUSIC_FILTER_QUERY_KEYS.tagsNested] = '0'
  }

  return query
}

export function serializeTracksFilterToQuery (
  filter: MusicTracksFilterQuery
): Record<string, string> {
  const query = serializeArtistsFilterToQuery(filter)

  if (filter.rates.length) {
    query[MUSIC_FILTER_QUERY_KEYS.rates] = filter.rates.join(',')
  }

  const isDefaultSort = (
    filter.sortField === DEFAULT_TRACKS_FILTER.sortField &&
    filter.sortDesc === DEFAULT_TRACKS_FILTER.sortDesc
  )

  if (!isDefaultSort) {
    const prefix = filter.sortDesc ? '-' : ''
    query[MUSIC_FILTER_QUERY_KEYS.sort] = `${prefix}${filter.sortField}`
  }

  return query
}

export function stripMusicFilterQuery (query: LocationQuery): LocationQueryRaw {
  const nextQuery: LocationQueryRaw = { ...query }

  for (const key of Object.keys(nextQuery)) {
    if (MUSIC_FILTER_QUERY_KEY_SET.has(key)) {
      delete nextQuery[key]
    }
  }

  return nextQuery
}

function normalizeQuery (query: LocationQuery | LocationQueryRaw): string {
  const entries = Object.entries(query)
    .filter(([, value]) => value !== undefined && value !== null && value !== '')
    .map(([key, value]) => [key, Array.isArray(value) ? value.join(',') : String(value)] as const)
    .sort(([left], [right]) => left.localeCompare(right))

  return JSON.stringify(entries)
}

export function areLocationQueriesEqual (
  left: LocationQuery | LocationQueryRaw,
  right: LocationQuery | LocationQueryRaw
): boolean {
  return normalizeQuery(left) === normalizeQuery(right)
}

export function areArtistsFiltersEqual (
  left: MusicArtistsFilterQuery,
  right: MusicArtistsFilterQuery
): boolean {
  return (
    left.name === right.name &&
    left.tagsMatch === right.tagsMatch &&
    left.tagsNested === right.tagsNested &&
    left.tags.slice().sort().join(',') === right.tags.slice().sort().join(',')
  )
}

export function areTracksFiltersEqual (
  left: MusicTracksFilterQuery,
  right: MusicTracksFilterQuery
): boolean {
  return (
    areArtistsFiltersEqual(left, right) &&
    left.sortField === right.sortField &&
    left.sortDesc === right.sortDesc &&
    left.rates.slice().sort().join(',') === right.rates.slice().sort().join(',')
  )
}
