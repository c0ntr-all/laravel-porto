<template>
  <q-card flat>
    <q-card-section>
      <div class="text-h5 q-mb-md">Похожие исполнители</div>
      <MusicArtistsListSkeleton
        v-if="loading"
        :card-mode="viewMode"
      />
      <MusicArtistsList
        v-else-if="artists.length"
        :artists="artists"
        :card-mode="viewMode"
      />
      <AppNoResultsPlug
        v-else
        title="Нет похожих исполнителей"
        :body="emptyBody"
      />
    </q-card-section>
  </q-card>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { artistApi } from 'src/api/requests/artistApi'
import { mapArtistsResponse } from 'src/api/mappers/Music/artist.mapper'
import { handleApiError } from 'src/utils/jsonapi'
import { useArtistsViewMode } from 'src/composables/client/Music/useArtistsViewMode'
import MusicArtistsList from 'src/components/client/Music/MusicArtistsList.vue'
import MusicArtistsListSkeleton from 'src/components/client/Music/MusicArtistsListSkeleton.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'
import { IArtist } from 'src/types'

const props = defineProps<{
  artistId: string
  hasTags: boolean
}>()

const { viewMode } = useArtistsViewMode()
const loading = ref(false)
const artists = ref<IArtist[]>([])
let requestId = 0

const emptyBody = computed(() => (
  props.hasTags
    ? 'Нет других исполнителей с таким же набором тегов'
    : 'У исполнителя нет тегов, по которым можно искать похожих'
))

const load = async (id: string): Promise<void> => {
  requestId += 1
  const current = requestId

  if (!props.hasTags) {
    artists.value = []
    loading.value = false
    return
  }

  loading.value = true

  try {
    const response = await artistApi.getSimilarArtists(id)
    if (current !== requestId) {
      return
    }
    artists.value = mapArtistsResponse(response)
  } catch (error) {
    if (current === requestId) {
      handleApiError(error)
      artists.value = []
    }
  } finally {
    if (current === requestId) {
      loading.value = false
    }
  }
}

watch(() => [props.artistId, props.hasTags] as const, ([id]) => {
  if (id) {
    void load(id)
  }
}, { immediate: true })
</script>
