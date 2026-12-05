<template>
  <section v-if="isLoading || posts.length" class="movie-watch-history">
    <div class="movie-watch-history__title">Просмотры</div>

    <q-markup-table v-if="posts.length" class="movie-watch-history__table" flat wrap-cells>
      <thead>
        <tr>
          <th class="text-left">Название</th>
          <th class="text-left movie-watch-history__datetime">Дата</th>
          <th v-if="isTvSeries" class="text-left">Прогресс</th>
          <th class="text-left">Заметка</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="post in posts" :key="post.id">
          <td>{{ post.title || '—' }}</td>
          <td class="movie-watch-history__datetime">{{ formatPostDateTime(post) }}</td>
          <td v-if="isTvSeries" class="movie-watch-history__progress">
            {{ formatSeriesWatchProgress(post.watch) || '—' }}
          </td>
          <td class="movie-watch-history__content">
            <div v-if="editingId === post.id" class="movie-watch-history__edit">
              <q-input
                v-model="draft"
                type="textarea"
                autogrow
                outlined
                dense
                maxlength="3000"
                label="Заметка"
                :disable="saving"
              />
              <div class="movie-watch-history__edit-actions">
                <q-btn
                  unelevated
                  dense
                  no-caps
                  color="primary"
                  label="Сохранить"
                  :loading="saving"
                  @click="saveNote(post)"
                />
                <q-btn
                  flat
                  dense
                  no-caps
                  label="Отмена"
                  :disable="saving"
                  @click="cancelEdit"
                />
              </div>
            </div>
            <div v-else class="movie-watch-history__note">
              <span>{{ post.content || '—' }}</span>
              <q-btn
                flat
                dense
                round
                icon="edit"
                type="button"
                aria-label="Изменить заметку"
                @click="startEdit(post)"
              />
            </div>
          </td>
        </tr>
      </tbody>
    </q-markup-table>

    <div v-else class="movie-watch-history__skeleton">
      <q-skeleton type="text" width="40%" />
      <q-skeleton type="text" width="100%" />
      <q-skeleton type="text" width="90%" />
    </div>
  </section>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { postApi } from 'src/api/requests/postApi'
import { mapResponse } from 'src/utils/jsonApiMapper'
import { handleApiError, handleApiSuccess } from 'src/utils/jsonapi'
import { normalizePost, normalizePosts } from 'src/api/mappers/post.response.mapper'
import { formatPostDateTime } from 'src/utils/LifeLog/post'
import { formatSeriesWatchProgress } from 'src/utils/LifeLog/seriesWatch'
import { MovieTypeEnum } from 'src/enums/Movie/MovieTypeEnum'
import { IPost } from 'src/types'

const props = defineProps<{
  movieId: string
  movieType?: MovieTypeEnum
}>()

const isTvSeries = computed(() => props.movieType === MovieTypeEnum.TV_SERIES)

const posts = ref<IPost[]>([])
const isLoading = ref(false)
const editingId = ref<string | null>(null)
const draft = ref('')
const saving = ref(false)
let requestId = 0

async function loadWatchHistory(movieId: string): Promise<void> {
  requestId += 1
  const currentRequest = requestId

  isLoading.value = true
  posts.value = []
  editingId.value = null
  draft.value = ''

  try {
    const response = await postApi.getPosts({
      movie_id: movieId
    })

    if (currentRequest !== requestId) {
      return
    }

    posts.value = normalizePosts(mapResponse(response) as IPost[])
  } catch (error) {
    if (currentRequest !== requestId) {
      return
    }

    posts.value = []
    handleApiError(error)
  } finally {
    if (currentRequest === requestId) {
      isLoading.value = false
    }
  }
}

function startEdit(post: IPost): void {
  if (saving.value) {
    return
  }

  editingId.value = post.id
  draft.value = post.content ?? ''
}

function cancelEdit(): void {
  if (saving.value) {
    return
  }

  editingId.value = null
  draft.value = ''
}

async function saveNote(post: IPost): Promise<void> {
  if (saving.value || editingId.value !== post.id) {
    return
  }

  const content = draft.value.trim()

  if (content === (post.content ?? '').trim()) {
    cancelEdit()
    return
  }

  saving.value = true

  try {
    const response = await postApi.updatePost(post.id, { content })
    const updated = normalizePost(mapResponse(response)[0] as IPost)
    posts.value = posts.value.map(item => (
      item.id === post.id ? { ...item, content: updated.content } : item
    ))
    handleApiSuccess(response)
    editingId.value = null
    draft.value = ''
  } catch (error) {
    handleApiError(error)
  } finally {
    saving.value = false
  }
}

watch(
  () => props.movieId,
  (movieId) => {
    void loadWatchHistory(movieId)
  },
  { immediate: true }
)
</script>

<style lang="scss" scoped>
.movie-watch-history {
  margin-top: 2rem;

  &__title {
    margin-bottom: 12px;
    font-size: 18px;
    font-weight: 600;
    color: #282f53;
  }

  &__table {
    width: 100%;
    background: #fff;
    border: 1px solid rgba(40, 47, 83, 0.08);
    border-radius: 12px;
    overflow: hidden;

    :deep(th) {
      font-size: 13px;
      font-weight: 600;
      color: #777a8f;
      background: rgba(40, 47, 83, 0.03);
    }

    :deep(td),
    :deep(th) {
      padding: 10px 14px;
      vertical-align: top;
    }

    :deep(td) {
      font-size: 14px;
      color: #282f53;
    }
  }

  &__datetime {
    width: 160px;
    white-space: nowrap;
  }

  &__content {
    white-space: pre-line;
    word-break: break-word;
  }

  &__note {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
  }

  &__edit {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 220px;
  }

  &__edit-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
  }

  &__progress {
    min-width: 180px;
    white-space: normal;
  }

  &__skeleton {
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
}

@media (max-width: 700px) {
  .movie-watch-history__datetime {
    width: auto;
    white-space: normal;
  }
}
</style>
