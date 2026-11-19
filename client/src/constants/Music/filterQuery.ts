export const MUSIC_FILTER_QUERY_KEYS = {
  search: 'q',
  tags: 'tags',
  tagsMatch: 'tags_match',
  tagsNested: 'tags_nested',
  rates: 'rates',
  sort: 'sort'
} as const

export type MusicFilterQueryKey =
  typeof MUSIC_FILTER_QUERY_KEYS[keyof typeof MUSIC_FILTER_QUERY_KEYS]

export const MUSIC_FILTER_QUERY_KEY_SET = new Set<string>(
  Object.values(MUSIC_FILTER_QUERY_KEYS)
)
