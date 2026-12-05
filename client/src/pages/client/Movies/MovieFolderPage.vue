<template>
  <MoviesShell>
    <template #sidebar>
      <MovieFoldersSidebar />
    </template>

    <header class="movie-folder-page__head">
      <div>
        <h1 class="movie-folder-page__title">{{ folder?.name || 'Папка' }}</h1>
        <div class="movie-folder-page__caption">
          Фильмы в этой папке
        </div>
      </div>

      <div class="movie-folder-page__tools">
        <q-btn
          v-if="canImport"
          outline
          no-caps
          color="primary"
          icon="upload_file"
          label="Загрузить из CSV"
          @click="importOpen = true"
        />
        <q-btn-toggle
          v-model="viewMode"
          class="movie-folder-page__view"
          unelevated
          dense
          no-caps
          toggle-color="primary"
          color="grey-2"
          text-color="primary"
          :options="viewModeOptions"
        >
        <template #tile>
          <q-icon name="grid_view" size="sm" />
          <q-tooltip>Плитка</q-tooltip>
        </template>
        <template #list>
          <q-icon name="view_agenda" size="sm" />
          <q-tooltip>Список</q-tooltip>
        </template>
        </q-btn-toggle>
      </div>
    </header>

    <MoviesPageSkeleton
      v-if="isResolving || (folderStore.isFolderMoviesLoading && !folderStore.folderMovies.length)"
      :view-mode="viewMode"
    />

    <template v-else-if="folderStore.folderMovies.length">
      <div v-if="viewMode === MoviesViewModeEnum.TILE" class="movies-grid">
        <MovieCard
          v-for="movie in folderStore.folderMovies"
          :key="movie.id"
          :movie="movie"
        />
      </div>
      <div v-else class="movies-list">
        <MovieCardRow
          v-for="movie in folderStore.folderMovies"
          :key="movie.id"
          :movie="movie"
        />
      </div>

      <div
        v-if="folderStore.hasMoreFolderMovies"
        ref="sentinel"
        class="movies-sentinel"
      />

      <div
        v-if="folderStore.isFolderMoviesLoadingMore"
        class="flex justify-center q-my-md"
      >
        <q-spinner color="primary" size="2em" />
      </div>
    </template>

    <q-card v-else-if="folder" class="q-mb-md" flat>
      <AppNoResultsPlug
        title="В папке пока пусто"
        body="Добавьте фильмы кнопками «Буду смотреть» или «Просмотрено» на карточках."
      />
    </q-card>

    <q-card v-else class="q-mb-md" flat>
      <AppNoResultsPlug
        title="Папка не найдена"
        body="Папка могла быть удалена или недоступна."
      />
    </q-card>

    <AppModal
      v-model="importOpen"
      width="560px"
      scrollable
      :persistent="folderStore.isImporting"
    >
      <template #header>
        Загрузить из CSV
      </template>
      <template #body>
        <MovieFolderCsvImportDialog
          v-if="importOpen && folder"
          :folder-id="folder.id"
          @cancel="importOpen = false"
          @imported="importOpen = false"
        />
      </template>
    </AppModal>
  </MoviesShell>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { useMovieFolderStore } from 'src/stores/modules/movieFolderStore'
import { useScrollSentinel } from 'src/composables/useScrollSentinel'
import { MoviesViewModeEnum } from 'src/enums/Movie/MoviesViewModeEnum'
import { SystemMovieFolderEnum } from 'src/enums/Movie/SystemMovieFolderEnum'
import { useMoviesViewMode } from 'src/composables/client/Movies/useMoviesViewMode'
import MovieCard from 'src/components/client/Movies/MovieCard.vue'
import MovieFolderCsvImportDialog from 'src/components/client/Movies/MovieFolderCsvImportDialog.vue'
import AppModal from 'src/components/default/AppModal.vue'
import MovieCardRow from 'src/components/client/Movies/MovieCardRow.vue'
import MovieFoldersSidebar from 'src/components/client/Movies/MovieFoldersSidebar.vue'
import MoviesShell from 'src/components/client/Movies/MoviesShell.vue'
import MoviesPageSkeleton from 'src/pages/client/Movies/MoviesPageSkeleton.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'

const props = defineProps<{
  id: string
}>()

const folderStore = useMovieFolderStore()
const { viewMode } = useMoviesViewMode()
const isResolving = ref(true)
const importOpen = ref(false)
const folder = computed(() => folderStore.folderById(props.id))
const canImport = computed(() => (
  Boolean(folder.value) && folder.value?.slug !== SystemMovieFolderEnum.WATCHED
))

const viewModeOptions = [
  { value: MoviesViewModeEnum.TILE, slot: 'tile' },
  { value: MoviesViewModeEnum.LIST, slot: 'list' }
]

const { sentinel } = useScrollSentinel(
  () => { void folderStore.getFolderMovies(props.id, { append: true }) },
  () => (
    folderStore.hasMoreFolderMovies &&
    !folderStore.isFolderMoviesLoading &&
    !folderStore.isFolderMoviesLoadingMore
  )
)

watch(
  () => props.id,
  async (id) => {
    importOpen.value = false
    isResolving.value = true
    await folderStore.getFolders()
    await folderStore.getFolder(id)
    await folderStore.getFolderMovies(id)
    isResolving.value = false
  },
  { immediate: true }
)
</script>

<style lang="scss" scoped>
.movie-folder-page {
  &__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px 16px;
    margin-bottom: 1.25rem;
  }

  &__tools {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
  }

  &__view {
    flex-shrink: 0;
  }

  &__title {
    margin: 0 0 4px;
    font-size: 2rem;
    line-height: 1.2;
    font-weight: 700;
    color: #282f53;
  }

  &__caption {
    color: #777a8f;
    font-size: 15px;
  }
}

.movies-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
  gap: 1.5rem 1.25rem;
}

.movies-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.movies-sentinel {
  height: 1px;
}
</style>
