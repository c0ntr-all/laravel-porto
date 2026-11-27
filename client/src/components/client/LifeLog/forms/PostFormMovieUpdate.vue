<template>
  <div class="lifelog-post-form">
    <div class="lifelog-post-form__movie q-pa-md">
      <q-select
        v-model="selectedMovie"
        :options="movieOptions"
        option-label="title"
        use-input
        fill-input
        hide-selected
        input-debounce="300"
        :loading="isSearchLoading"
        label="Фильм или сериал"
        outlined
        dense
        clearable
        :rules="[() => !!selectedMovie || !!movieInput.trim() || 'Укажите название']"
        @filter="filterMovies"
        @input-value="onMovieInputValue"
        @popup-show="onMoviePopupShow"
      >
        <template #option="scope">
          <q-item v-bind="scope.itemProps">
            <q-item-section>
              <q-item-label>{{ scope.opt.title }}</q-item-label>
              <q-item-label caption>
                {{ movieOptionCaption(scope.opt) }}
              </q-item-label>
            </q-item-section>
          </q-item>
        </template>
      </q-select>

      <PostFormSeriesWatchFields
        v-if="isTvSeriesSelected && selectedMovie"
        v-model="watchModel"
        :movie-id="selectedMovie.id"
        class="q-mt-md"
      />

      <PostFormStoppedAtField
        v-else-if="selectedMovie"
        v-model="movieStoppedAt"
        class="q-mt-md"
      />
    </div>

    <div class="lifelog-post-form__title q-px-md q-pt-md q-pb-sm">
      <q-input
        v-model="model.title"
        class="q-pa-none"
        label="Заголовок"
        dense
        outlined
      />
    </div>

    <div class="lifelog-post-form__content q-px-md q-pt-md q-pb-sm">
      <q-editor
        v-model="model.content"
        min-height="5rem"
        style="border-radius: 0"
      />
    </div>

    <div class="lifelog-post-form__tags q-pa-md">
      <PostFormCreateTags
        ref="formTagsRef"
        v-model="model"
      />
    </div>

    <div class="lifelog-post-form__period q-px-md q-pb-sm">
      <div class="text-subtitle2 text-grey-8 q-mb-sm">Начало просмотра</div>
      <div class="flex items-center q-gutter-sm">
        <AppDatetimeField
          v-if="hasStartedAt && !isStartNullTime"
          class="lifelog-post-form__datetime"
          v-model="startDatetime"
        />
        <AppDateField
          v-else-if="hasStartedAt"
          class="lifelog-post-form__datetime"
          v-model="startDatetime"
        />
        <q-btn
          v-if="!hasStartedAt"
          flat
          dense
          no-caps
          color="primary"
          icon="add"
          label="Указать начало"
          @click="enableStartedAt"
        />
        <template v-else>
          <q-checkbox
            v-model="isStartNullTime"
            label="не учитывать время"
          />
          <q-btn
            flat
            dense
            round
            color="grey-7"
            icon="close"
            @click="clearStartedAt"
          >
            <q-tooltip>Убрать дату начала</q-tooltip>
          </q-btn>
        </template>
      </div>
    </div>

    <div class="lifelog-post-form-actions flex justify-between q-pa-md">
      <div class="lifelog-post-form-actions__left">
        <div class="text-subtitle2 text-grey-8 q-mb-sm">Окончание</div>
        <div class="flex">
          <AppDatetimeField
            v-if="!model.isNullTime"
            class="lifelog-post-form__datetime"
            v-model="model.datetime"
          />
          <AppDateField
            v-else
            class="lifelog-post-form__datetime"
            v-model="model.datetime"
          />
          <q-checkbox
            v-model="model.isNullTime"
            name="не учитывать время"
            label="не учитывать время"
            @update:model-value="onNullTimeChange"
          />
        </div>
        <q-checkbox
          v-model="model.is_draft"
          class="q-mt-xs"
          name="Черновик"
          label="Черновик"
        />
      </div>
      <div class="lifelog-post-form-actions__right self-end">
        <q-btn
          label="Сохранить"
          color="primary"
          no-caps
          :loading="isSubmitting"
          :disable="isSubmitting || !canSubmit"
          :round="false"
          @click="submit"
        />
      </div>
    </div>
  </div>
</template>

<script lang="ts" setup>
import { computed, onMounted, ref, toRaw, watch } from 'vue'
import { applyIsNullTimeToDatetime, getCurrentDateTime } from 'src/utils/datetime'
import { usePostStore } from 'src/stores/modules/postStore'
import { IPost, IPostUpdateModel } from 'src/types'
import { IMovie } from 'src/types/Movie'
import { ISeriesWatchProgress } from 'src/types/LifeLog/watch'
import { PostContentTypeEnum } from 'src/enums/LifeLog/PostContentTypeEnum'
import { MovieTypeEnum, MOVIE_TYPE_LABELS } from 'src/enums/Movie/MovieTypeEnum'
import { movieApi } from 'src/api/requests/movieApi'
import { mapMovieResponse, mapMoviesResponse } from 'src/api/mappers/Movie/movie.mapper'
import {
  emptyMovieWatchProgress,
  emptySeriesWatchProgress,
  isSeriesWatchValid,
  isStoppedAtValid,
  normalizeMovieWatchProgress,
  normalizeSeriesWatchProgress
} from 'src/utils/LifeLog/seriesWatch'
import { markEpisodesWatchedIfNeeded } from 'src/utils/Movie/markEpisodesWatched'
import {
  parseStartedAtToForm,
  serializeStartedAt
} from 'src/utils/LifeLog/startedAt'
import AppDatetimeField from 'src/components/default/AppDatetimeField.vue'
import AppDateField from 'src/components/default/AppDateField.vue'
import PostFormCreateTags from 'src/components/client/LifeLog/forms/PostFormCreateTags.vue'
import PostFormSeriesWatchFields from 'src/components/client/LifeLog/forms/PostFormSeriesWatchFields.vue'
import PostFormStoppedAtField from 'src/components/client/LifeLog/forms/PostFormStoppedAtField.vue'

interface ITagsRef {
  resetAvailableTags: () => void
}

const props = defineProps<{
  post: IPost
}>()

const emit = defineEmits<{
  success: []
}>()

const postStore = usePostStore()

const model = ref<IPostUpdateModel>({
  title: '',
  content: '',
  content_type: PostContentTypeEnum.MOVIE,
  is_draft: false,
  tags: [],
  newTags: [],
  datetime: getCurrentDateTime(),
  isNullTime: false,
  attachments: [],
  movie_id: null,
  movie_title: null,
  watch: emptySeriesWatchProgress(),
  started_at: null
})

const hasStartedAt = ref(false)
const startDatetime = ref('')
const isStartNullTime = ref(true)
const movieStoppedAt = ref<string | null>(null)

const watchModel = computed({
  get (): ISeriesWatchProgress {
    return model.value.watch ?? emptySeriesWatchProgress()
  },
  set (value: ISeriesWatchProgress) {
    model.value.watch = value
  }
})

const originalPost = ref<IPostUpdateModel | null>(null)
const isSubmitting = ref(false)
const formTagsRef = ref<ITagsRef | null>(null)

const selectedMovie = ref<IMovie | null>(null)
const movieInput = ref('')
const movieOptions = ref<IMovie[]>([])
const isSearchLoading = ref(false)

const RECENT_MOVIES_LIMIT = 5
let searchRequestId = 0

const isTvSeriesSelected = computed(() => {
  return selectedMovie.value?.type === MovieTypeEnum.TV_SERIES
})

const canSubmit = computed(() => {
  if (!selectedMovie.value && !movieInput.value.trim()) {
    return false
  }

  if (isTvSeriesSelected.value) {
    return isSeriesWatchValid(model.value.watch, { requireEpisodeSelection: true })
  }

  return isStoppedAtValid(movieStoppedAt.value)
})

function resolveWatchedAt (): string | null {
  const datePart = model.value.datetime.trim().split(/\s+/)[0]
  if (!datePart) {
    return null
  }

  if (model.value.isNullTime) {
    return `${datePart} 00:00`
  }

  const timePart = model.value.datetime.trim().split(/\s+/)[1]
  const match = timePart?.match(/^(\d{1,2}):(\d{2})/)
  if (!match) {
    return `${datePart} 00:00`
  }

  return `${datePart} ${match[1].padStart(2, '0')}:${match[2]}`
}

const movieOptionCaption = (movie: IMovie) => {
  const typeLabel = MOVIE_TYPE_LABELS[movie.type] ?? movie.type
  return movie.year ? `${typeLabel} · ${movie.year}` : typeLabel
}

function applyStartedAtToForm (startedAt: string | null | undefined) {
  const parsed = parseStartedAtToForm(startedAt)
  if (!parsed.datetime) {
    hasStartedAt.value = false
    startDatetime.value = ''
    isStartNullTime.value = true
    model.value.started_at = null
    return
  }

  hasStartedAt.value = true
  startDatetime.value = parsed.datetime
  isStartNullTime.value = parsed.isNullTime
  model.value.started_at = startedAt ?? null
}

function enableStartedAt () {
  hasStartedAt.value = true
  startDatetime.value = model.value.datetime.split(' ')[0]
  isStartNullTime.value = true
}

function clearStartedAt () {
  hasStartedAt.value = false
  startDatetime.value = ''
  isStartNullTime.value = true
  model.value.started_at = null
}

function syncStartedAtToModel () {
  model.value.started_at = hasStartedAt.value
    ? serializeStartedAt(startDatetime.value, isStartNullTime.value)
    : null
}

function mapPostToModel (post: IPost): IPostUpdateModel {
  const rawPost = toRaw(post)
  const isSeries = rawPost.movie?.type === MovieTypeEnum.TV_SERIES

  return {
    title: rawPost.title ?? '',
    content: rawPost.content ?? '',
    content_type: rawPost.content_type ?? PostContentTypeEnum.MOVIE,
    is_draft: Boolean(rawPost.is_draft),
    tags: [...(rawPost.tags ?? [])],
    newTags: [],
    datetime: rawPost.time ? `${rawPost.date} ${rawPost.time}` : rawPost.date,
    isNullTime: !rawPost.time,
    attachments: [],
    movie_id: rawPost.movie ? Number(rawPost.movie.id) : null,
    movie_title: null,
    watch: isSeries
      ? (normalizeSeriesWatchProgress(rawPost.watch) ?? emptySeriesWatchProgress())
      : (normalizeMovieWatchProgress(rawPost.watch) ?? emptyMovieWatchProgress()),
    started_at: rawPost.started_at ?? null
  }
}

function syncMovieStoppedAtFromModel () {
  if (isTvSeriesSelected.value) {
    movieStoppedAt.value = null
    return
  }

  movieStoppedAt.value = model.value.watch?.stopped_at ?? null
}

function syncMovieFieldsToModel () {
  if (selectedMovie.value) {
    model.value.movie_id = Number(selectedMovie.value.id)
    model.value.movie_title = null
    model.value.content_type = PostContentTypeEnum.MOVIE

    if (selectedMovie.value.type === MovieTypeEnum.TV_SERIES) {
      model.value.watch = normalizeSeriesWatchProgress(model.value.watch) ??
        emptySeriesWatchProgress()
      movieStoppedAt.value = null
    } else {
      model.value.watch = movieStoppedAt.value
        ? { ...emptyMovieWatchProgress(), stopped_at: movieStoppedAt.value }
        : emptyMovieWatchProgress()
    }

    return
  }

  model.value.movie_id = null
  model.value.movie_title = movieInput.value.trim() || null
  model.value.content_type = PostContentTypeEnum.MOVIE
  model.value.watch = null
  movieStoppedAt.value = null
}

const onMovieInputValue = (value: string) => {
  movieInput.value = value

  if (selectedMovie.value && value !== selectedMovie.value.title) {
    selectedMovie.value = null
  }

  syncMovieFieldsToModel()
}

const loadMovieOptions = (
  term: string,
  update?: (fn: () => void) => void
) => {
  const requestId = ++searchRequestId
  isSearchLoading.value = true

  const query = term.length > 0
    ? { search: term }
    : { sort: '-created_at' }

  void movieApi
    .getMovies(query)
    .then(response => {
      if (requestId !== searchRequestId) {
        return
      }

      const movies = mapMoviesResponse(response)
      const nextOptions = term.length > 0
        ? movies
        : movies.slice(0, RECENT_MOVIES_LIMIT)

      const apply = () => {
        movieOptions.value = nextOptions
      }

      if (update) {
        update(apply)
      } else {
        apply()
      }
    })
    .catch(() => {
      if (requestId !== searchRequestId) {
        return
      }

      const apply = () => {
        movieOptions.value = []
      }

      if (update) {
        update(apply)
      } else {
        apply()
      }
    })
    .finally(() => {
      if (requestId === searchRequestId) {
        isSearchLoading.value = false
      }
    })
}

const filterMovies = (val: string, update: (fn: () => void) => void) => {
  movieInput.value = val
  loadMovieOptions(val.trim(), update)
}

const onMoviePopupShow = () => {
  if (movieInput.value.trim().length > 0) {
    return
  }

  loadMovieOptions('')
}

async function submit () {
  if (isSubmitting.value || !originalPost.value || !canSubmit.value) {
    return
  }

  syncMovieFieldsToModel()
  syncStartedAtToModel()
  isSubmitting.value = true

  const wasDraft = Boolean(props.post.is_draft)
  const publishing = wasDraft && !model.value.is_draft
  const movieId = selectedMovie.value?.id ?? null
  const episodeIdsToMark = isTvSeriesSelected.value
    ? [...(model.value.watch?.episode_ids ?? [])]
    : []
  const watchedAt = resolveWatchedAt()
  const shouldMarkWatched = !model.value.is_draft && (
    publishing || episodeIdsToMark.length > 0
  )

  try {
    const updatedPost = await postStore.updatePost(
      props.post.id,
      model.value,
      props.post,
      []
    )

    if (updatedPost) {
      const nextModel = mapPostToModel(updatedPost)
      model.value = nextModel
      originalPost.value = structuredClone(nextModel)
      applyStartedAtToForm(nextModel.started_at)
      selectedMovie.value = updatedPost.movie ?? null
      movieInput.value = updatedPost.movie?.title ?? ''
      syncMovieStoppedAtFromModel()
      formTagsRef.value?.resetAvailableTags()
      emit('success')

      if (shouldMarkWatched && movieId && episodeIdsToMark.length) {
        try {
          const movieResponse = await movieApi.getMovie(movieId)
          const movie = mapMovieResponse(movieResponse)
          const episodes = (movie.seasons ?? []).flatMap(season => season.episodes)
          await markEpisodesWatchedIfNeeded(episodes, episodeIdsToMark, watchedAt)
        } catch {
          // ignore
        }
      }
    }
  } finally {
    isSubmitting.value = false
  }
}

const onNullTimeChange = (isNullTime: boolean | null) => {
  model.value.datetime = applyIsNullTimeToDatetime(
    model.value.datetime,
    Boolean(isNullTime)
  )
}

watch(isStartNullTime, newValue => {
  if (!hasStartedAt.value || !startDatetime.value) {
    return
  }

  startDatetime.value = applyIsNullTimeToDatetime(startDatetime.value, newValue)
})

watch(selectedMovie, () => {
  syncMovieFieldsToModel()
})

watch(movieStoppedAt, value => {
  if (isTvSeriesSelected.value) {
    return
  }

  model.value.watch = value
    ? { ...emptyMovieWatchProgress(), stopped_at: value }
    : emptyMovieWatchProgress()
})

onMounted(() => {
  const initial = mapPostToModel(props.post)
  model.value = initial
  originalPost.value = structuredClone(initial)
  applyStartedAtToForm(initial.started_at)
  selectedMovie.value = props.post.movie ?? null
  movieInput.value = props.post.movie?.title ?? ''
  syncMovieStoppedAtFromModel()
})
</script>

<style lang="scss" scoped>
.lifelog-post-form {
  width: 100%;
  background-color: #ffffff;

  &__datetime {
    width: 240px;
  }

  &__period {
    background-color: #ffffff;
  }

  &-actions {
    background-color: #fbfbfb;
  }
}
</style>
