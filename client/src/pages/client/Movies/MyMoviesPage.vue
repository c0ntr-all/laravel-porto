<template>
  <router-view v-if="route.name === 'movie-folder'" />

  <MoviesShell v-else>
    <template #sidebar>
      <MovieFoldersSidebar />
    </template>

    <MoviesPageSkeleton v-if="isResolving" :view-mode="viewMode" />

    <q-card v-else flat>
      <AppNoResultsPlug
        title="Папка «Буду смотреть» недоступна"
        body="Выберите другую папку слева или создайте новую."
      />
    </q-card>
  </MoviesShell>
</template>

<script lang="ts" setup>
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMovieFolderStore } from 'src/stores/modules/movieFolderStore'
import { SystemMovieFolderEnum } from 'src/enums/Movie/SystemMovieFolderEnum'
import { useMoviesViewMode } from 'src/composables/client/Movies/useMoviesViewMode'
import MoviesShell from 'src/components/client/Movies/MoviesShell.vue'
import MovieFoldersSidebar from 'src/components/client/Movies/MovieFoldersSidebar.vue'
import MoviesPageSkeleton from 'src/pages/client/Movies/MoviesPageSkeleton.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'

const route = useRoute()
const router = useRouter()
const folderStore = useMovieFolderStore()
const { viewMode } = useMoviesViewMode()
const isResolving = ref(true)

watch(() => route.name, async (name) => {
  if (name !== 'movies-mine') {
    return
  }

  isResolving.value = true
  await folderStore.getFolders()
  const watchlist = folderStore.folderBySlug(SystemMovieFolderEnum.WATCHLIST)

  if (route.name !== 'movies-mine') {
    return
  }

  if (watchlist) {
    await router.replace({
      name: 'movie-folder',
      params: { id: watchlist.id }
    })
    return
  }

  isResolving.value = false
}, { immediate: true })
</script>
