<template>
  <div
    class="movie-folder-actions"
    :class="`movie-folder-actions--${variant}`"
    @click.prevent.stop
  >
    <q-btn
      v-for="action in actions"
      :key="action.slug"
      :class="{
        'movie-folder-actions__btn--active': action.active,
        'movie-folder-actions__btn--heart': action.slug === SystemMovieFolderEnum.FAVORITES
      }"
      :loading="folderStore.isPending(movie.id, folderId(action.slug))"
      :icon="action.icon"
      :label="showsLabels && !action.iconOnly ? action.label : undefined"
      :round="variant === 'overlay' || Boolean(action.iconOnly)"
      unelevated
      no-caps
      dense
      type="button"
      @click="onAction(action.slug)"
    >
      <q-tooltip v-if="variant === 'overlay' || action.iconOnly">{{ action.label }}</q-tooltip>
      <MovieWatchLogMenu
        v-if="action.slug === SystemMovieFolderEnum.WATCHED"
        v-model="logMenuOpen"
        :creating="logMenuCreating"
        :anchor="variant === 'overlay' ? 'top middle' : 'bottom left'"
        :self="variant === 'overlay' ? 'bottom middle' : 'top left'"
        @yes="confirmLogPost"
      />
    </q-btn>

    <q-btn
      v-if="showsLabels"
      class="movie-folder-actions__more"
      round
      dense
      unelevated
      type="button"
      icon="more_vert"
    >
      <q-tooltip>Папки</q-tooltip>
      <q-menu>
        <q-list class="movie-folder-actions__menu" dense>
          <q-item
            v-for="folder in folderStore.sortedFolders"
            :key="folder.id"
            clickable
            @click="onPickFolder(folder.id)"
          >
            <q-item-section>{{ folder.name }}</q-item-section>
            <q-item-section v-if="isSelected(folder.id)" side>
              <q-icon name="check" color="primary" />
            </q-item-section>
          </q-item>
        </q-list>
      </q-menu>
    </q-btn>
  </div>
</template>

<script lang="ts" setup>
import { computed, ref } from 'vue'
import { IMovie } from 'src/types/Movie'
import { useMovieFolderStore } from 'src/stores/modules/movieFolderStore'
import {
  SYSTEM_MOVIE_FOLDER_LABELS,
  SystemMovieFolderEnum
} from 'src/enums/Movie/SystemMovieFolderEnum'
import { getCurrentDateTime } from 'src/utils/datetime'
import {
  createMovieWatchPost,
  IMovieWatchLogTarget
} from 'src/utils/LifeLog/movieWatchPost'
import { isMovieInFolderRecord } from 'src/utils/movieFolders'
import MovieWatchLogMenu from 'src/components/client/Movies/MovieWatchLogMenu.vue'

const props = defineProps<{
  movie: IMovie
  variant: 'overlay' | 'row' | 'page'
}>()

const folderStore = useMovieFolderStore()
const showsLabels = computed(() => props.variant === 'row' || props.variant === 'page')
const logMenuOpen = ref(false)
const logMenuCreating = ref(false)
const pendingLog = ref<IMovieWatchLogTarget | null>(null)

function folderId(slug: SystemMovieFolderEnum): string {
  return folderStore.folderBySlug(slug)?.id ?? slug
}

function isSelected(id: string): boolean {
  const folder = folderStore.folderById(id)

  return folder ? isMovieInFolderRecord(props.movie, folder) : false
}

function closeLogMenu(): void {
  if (logMenuCreating.value) {
    return
  }

  logMenuOpen.value = false
  pendingLog.value = null
}

async function confirmLogPost(): Promise<void> {
  const target = pendingLog.value

  if (!target || logMenuCreating.value) {
    return
  }

  logMenuCreating.value = true

  try {
    await createMovieWatchPost(target)
    pendingLog.value = null
    logMenuOpen.value = false
  } catch {
    // Ошибка уже показана в store
  } finally {
    logMenuCreating.value = false
  }
}

async function onAction(slug: SystemMovieFolderEnum): Promise<void> {
  if (slug === SystemMovieFolderEnum.WATCHED && logMenuCreating.value) {
    return
  }

  if (slug === SystemMovieFolderEnum.WATCHED && logMenuOpen.value) {
    closeLogMenu()
  }

  const markingWatched = slug === SystemMovieFolderEnum.WATCHED &&
    !folderStore.isMovieInFolder(props.movie, slug)
  const datetime = getCurrentDateTime()

  await folderStore.toggleMovieFolder(props.movie, slug)

  if (!markingWatched || !folderStore.isMovieInFolder(props.movie, SystemMovieFolderEnum.WATCHED)) {
    return
  }

  pendingLog.value = {
    kind: 'item',
    movie: props.movie,
    datetime
  }
  logMenuOpen.value = true
}

async function onPickFolder(value: string | number | null): Promise<void> {
  if (value === null || value === '') {
    return
  }

  const folder = folderStore.folderById(String(value))

  if (!folder) {
    return
  }

  await folderStore.toggleMovieInFolder(props.movie, folder)
}

const actions = computed(() => ([
  {
    slug: SystemMovieFolderEnum.WATCHLIST,
    label: SYSTEM_MOVIE_FOLDER_LABELS[SystemMovieFolderEnum.WATCHLIST],
    iconOnly: false,
    active: folderStore.isMovieInFolder(props.movie, SystemMovieFolderEnum.WATCHLIST),
    icon: folderStore.isMovieInFolder(props.movie, SystemMovieFolderEnum.WATCHLIST)
      ? 'bookmark'
      : 'bookmark_border'
  },
  {
    slug: SystemMovieFolderEnum.WATCHED,
    label: SYSTEM_MOVIE_FOLDER_LABELS[SystemMovieFolderEnum.WATCHED],
    iconOnly: false,
    active: folderStore.isMovieInFolder(props.movie, SystemMovieFolderEnum.WATCHED),
    icon: folderStore.isMovieInFolder(props.movie, SystemMovieFolderEnum.WATCHED)
      ? 'check_circle'
      : 'check_circle_outline'
  },
  {
    slug: SystemMovieFolderEnum.FAVORITES,
    label: SYSTEM_MOVIE_FOLDER_LABELS[SystemMovieFolderEnum.FAVORITES],
    iconOnly: true,
    active: folderStore.isMovieInFolder(props.movie, SystemMovieFolderEnum.FAVORITES),
    icon: folderStore.isMovieInFolder(props.movie, SystemMovieFolderEnum.FAVORITES)
      ? 'favorite'
      : 'favorite_border'
  }
]))
</script>

<style lang="scss" scoped>
.movie-folder-actions {
  display: flex;
  align-items: center;

  :deep(.q-btn) {
    background: rgba(255, 255, 255, 0.94);
    color: #282f53;
    box-shadow: 0 4px 12px rgba(18, 18, 18, 0.18);
  }

  :deep(.movie-folder-actions__btn--active) {
    background: $primary;
    color: #fff;
  }

  :deep(.movie-folder-actions__btn--heart.movie-folder-actions__btn--active) {
    background: #fff;
    color: #e53935;
  }

  &--overlay {
    position: absolute;
    left: 8px;
    right: 8px;
    bottom: 8px;
    z-index: 2;
    justify-content: center;
    gap: 8px;
  }

  &--row {
    flex-direction: row;
    flex-shrink: 0;
    flex-wrap: wrap;
    justify-content: flex-end;
    align-content: flex-start;
    gap: 8px;
    padding: 0;
  }

  &--page {
    flex-wrap: wrap;
    justify-content: flex-start;
    gap: 8px;

    :deep(.q-btn) {
      background: #fff;
      box-shadow: none;
      border: 1px solid rgba(40, 47, 83, 0.12);
    }

    :deep(.movie-folder-actions__btn--active) {
      background: $primary;
      color: #fff;
      border-color: transparent;
    }

    :deep(.movie-folder-actions__btn--heart.movie-folder-actions__btn--active) {
      background: #fff;
      color: #e53935;
      border-color: rgba(229, 57, 53, 0.35);
    }
  }

  &__menu {
    min-width: 220px;
  }
}
</style>
