<template>
  <div class="q-mb-md">
    <AppBackButton link="/movies" text="К фильмам" />
  </div>

  <div v-if="movieStore.isMovieLoading && !movieStore.movie" class="movie-page-skeleton">
    <q-skeleton class="movie-page-skeleton__poster" square />
    <div class="movie-page-skeleton__info">
      <q-skeleton type="text" width="60%" />
      <q-skeleton type="text" width="30%" />
      <q-skeleton type="text" width="90%" />
      <q-skeleton type="text" width="80%" />
    </div>
    <div class="movie-page-skeleton__aside">
      <q-skeleton type="text" width="70%" />
      <q-skeleton type="text" width="90%" />
      <q-skeleton type="text" width="80%" />
    </div>
  </div>

  <template v-else-if="movieStore.movie">
    <div class="movie-page">
      <div class="movie-page__poster">
        <q-img
          v-if="poster"
          :src="poster"
          :alt="movieStore.movie.title"
          class="movie-page__image"
          fit="cover"
        >
          <template #error>
            <div class="movie-page__placeholder">
              <q-icon name="movie" size="48px" />
            </div>
          </template>
        </q-img>
        <div v-else class="movie-page__placeholder">
          <q-icon name="movie" size="48px" />
        </div>
      </div>

      <div class="movie-page__main">
        <h1 class="movie-page__title">{{ movieStore.movie.title }}</h1>
        <q-btn
          class="movie-page__watchlist"
          flat
          no-caps
          dense
          type="button"
          padding="2px 8px 2px 0"
          :aria-pressed="inWatchlist"
          :loading="watchlistPending"
          @click="toggleWatchlist"
        >
          <q-icon
            class="movie-page__watchlist-icon"
            :class="{ 'movie-page__watchlist-icon--active': inWatchlist }"
            name="bookmark"
            size="20px"
          />
          <span>Буду смотреть</span>
        </q-btn>
        <div class="movie-page__meta">
          <q-chip color="primary" text-color="white" dense>
            {{ typeLabel }}
          </q-chip>
          <span v-if="movieStore.movie.year">{{ movieStore.movie.year }}</span>
        </div>
        <div v-if="countriesLabel" class="movie-page__line">
          {{ countriesLabel }}
        </div>
        <div v-if="movieStore.movie.genres.length" class="movie-page__genres">
          <q-chip
            v-for="genre in movieStore.movie.genres"
            :key="genre.id"
            outline
            color="primary"
            text-color="primary"
            dense
          >
            {{ genre.name }}
          </q-chip>
        </div>
        <q-btn
          v-if="kinopoiskUrl"
          class="movie-page__kinopoisk"
          unelevated
          no-caps
          color="primary"
          icon="open_in_new"
          label="Перейти на Кинопоиск"
          :href="kinopoiskUrl"
          target="_blank"
          rel="noopener noreferrer"
        />

        <div class="movie-page__description">
          <p v-if="movieStore.movie.description">{{ movieStore.movie.description }}</p>
          <p v-else class="text-grey-5">Описание отсутствует</p>
        </div>

        <div v-if="embedUrl" class="movie-page__embed">
          <iframe
            :src="embedUrl"
            title="Плеер"
            loading="lazy"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
            allowfullscreen
            referrerpolicy="strict-origin-when-cross-origin"
          />
        </div>

        <MovieCrewSection :credits="movieStore.movie.credits" :movie-id="movieStore.movie.id" />
      </div>

      <aside class="movie-page__aside">
        <MovieRatingPanel :rating="movieStore.movie.kp_rating" />
        <MovieActorsSidebar
          v-if="hasActors"
          :movie-id="movieStore.movie.id"
          :credits="movieStore.movie.credits"
          :actors-count="movieStore.movie.actors_count"
        />
      </aside>
    </div>

    <MovieSeasons />
    <MovieWatchHistory
      :movie-id="movieStore.movie.id"
      :movie-type="movieStore.movie.type"
    />
  </template>

  <q-card v-else class="q-mb-md" flat>
    <AppNoResultsPlug
      title="Фильм не найден"
      body="Запись могла быть удалена или недоступна."
    />
  </q-card>
</template>

<script lang="ts" setup>
import { computed, watch } from 'vue'
import { useMovieStore } from 'src/stores/modules/movieStore'
import { useMovieFolderStore } from 'src/stores/modules/movieFolderStore'
import { MOVIE_TYPE_LABELS } from 'src/enums/Movie/MovieTypeEnum'
import { SystemMovieFolderEnum } from 'src/enums/Movie/SystemMovieFolderEnum'
import { moviePosterUrl } from 'src/api/mappers/Movie/movie.mapper'
import { movieActorCredits } from 'src/utils/movieCredits'
import { kinopoiskMovieUrl } from 'src/utils/kinopoisk'
import AppBackButton from 'src/components/default/AppBackButton.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'
import MovieActorsSidebar from 'src/components/client/Movies/MovieActorsSidebar.vue'
import MovieCrewSection from 'src/components/client/Movies/MovieCrewSection.vue'
import MovieRatingPanel from 'src/components/client/Movies/MovieRatingPanel.vue'
import MovieSeasons from 'src/components/client/Movies/MovieSeasons.vue'
import MovieWatchHistory from 'src/components/client/Movies/MovieWatchHistory.vue'

const props = defineProps<{
  id: string
}>()

const movieStore = useMovieStore()
const folderStore = useMovieFolderStore()

const poster = computed(() => (
  movieStore.movie ? moviePosterUrl(movieStore.movie) : null
))
const typeLabel = computed(() => (
  movieStore.movie ? MOVIE_TYPE_LABELS[movieStore.movie.type] : ''
))
const inWatchlist = computed(() => (
  movieStore.movie
    ? folderStore.isMovieInFolder(movieStore.movie, SystemMovieFolderEnum.WATCHLIST)
    : false
))
const watchlistPending = computed(() => {
  const movie = movieStore.movie
  const folder = folderStore.folderBySlug(SystemMovieFolderEnum.WATCHLIST)

  if (!movie || !folder) {
    return false
  }

  return folderStore.isPending(movie.id, folder.id)
})
const countriesLabel = computed(() => (
  movieStore.movie?.countries.map(country => country.name).filter(Boolean).join(', ') ?? ''
))
const hasActors = computed(() => {
  const movie = movieStore.movie

  if (!movie) {
    return false
  }

  return movie.actors_count > 0 || movieActorCredits(movie.credits).length > 0
})
const kinopoiskUrl = computed(() => (
  movieStore.movie
    ? kinopoiskMovieUrl(movieStore.movie.kp_id, movieStore.movie.type)
    : null
))
const embedUrl = computed(() => httpUrl(movieStore.movie?.embed_link))

function httpUrl(value: string | null | undefined): string | null {
  const trimmed = value?.trim()

  if (!trimmed) {
    return null
  }

  try {
    const url = new URL(trimmed)

    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
      return null
    }

    return url.toString()
  } catch {
    return null
  }
}

async function toggleWatchlist(): Promise<void> {
  const movie = movieStore.movie

  if (!movie) {
    return
  }

  await folderStore.toggleMovieFolder(movie, SystemMovieFolderEnum.WATCHLIST)
}

watch(
  () => props.id,
  (id) => {
    void movieStore.getMovie(id)
    void folderStore.getFolders()
  },
  { immediate: true }
)
</script>

<style lang="scss" scoped>
.movie-page-skeleton,
.movie-page {
  display: grid;
  grid-template-columns: 220px minmax(0, 1fr) minmax(220px, 280px);
  gap: 2rem;
  align-items: start;
}

.movie-page-skeleton__poster,
.movie-page__poster {
  width: 220px;
  max-width: 100%;
  aspect-ratio: 2 / 3;
  border-radius: 16px;
  overflow: hidden;
}

.movie-page {
  &__image,
  &__placeholder {
    height: 100%;
  }

  &__placeholder {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #9aa0b8;
    background:
      linear-gradient(135deg, rgba(108, 95, 252, 0.12), rgba(38, 166, 154, 0.08));
  }

  &__title {
    margin: 0 0 0.35rem;
    font-size: 2rem;
    line-height: 1.2;
    font-weight: 700;
    color: #282f53;
  }

  &__watchlist {
    margin: 0 0 0.85rem;
    color: #282f53;
    font-size: 15px;
    font-weight: 600;

    :deep(.q-btn__content) {
      gap: 6px;
    }
  }

  &__watchlist-icon {
    color: #9aa0b8;

    &--active {
      color: $primary;
    }
  }

  &__meta {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 0.75rem;
    color: #777a8f;
    font-size: 15px;
  }

  &__line {
    margin-bottom: 0.75rem;
    color: #777a8f;
  }

  &__genres {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 1rem;
  }

  &__kinopoisk {
    margin-bottom: 1rem;
  }

  &__description {
    margin: 0;
    color: #282f53;
    font-size: 15px;
    line-height: 1.55;
    white-space: pre-line;

    p {
      margin: 0;
    }
  }

  &__embed {
    margin-top: 1.5rem;
    overflow: hidden;
    aspect-ratio: 16 / 9;
    border-radius: 16px;
    background: #111;

    iframe {
      display: block;
      width: 100%;
      height: 100%;
      border: 0;
    }
  }

  &__aside {
    min-width: 0;
    padding-left: 8px;
    border-left: 1px solid rgba(40, 47, 83, 0.08);
  }
}

@media (max-width: 1100px) {
  .movie-page-skeleton,
  .movie-page {
    grid-template-columns: 200px minmax(0, 1fr);
  }

  .movie-page__aside,
  .movie-page-skeleton__aside {
    grid-column: 1 / -1;
    border-left: none;
    padding-left: 0;
    padding-top: 8px;
    border-top: 1px solid rgba(40, 47, 83, 0.08);
  }
}

@media (max-width: 700px) {
  .movie-page-skeleton,
  .movie-page {
    grid-template-columns: 1fr;
  }

  .movie-page-skeleton__poster,
  .movie-page__poster {
    width: 180px;
  }
}
</style>
