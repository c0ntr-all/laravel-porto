<template>
  <ArtistTabAlbumsSkeleton v-if="loading"/>
  <q-card class="q-mb-md" flat v-else>
    <q-card-section>
      <div class="artist-albums q-mb-lg">
        <div class="artist-albums__head q-mb-sm">
          <div class="text-h5">Альбомы</div>
          <q-btn-toggle
            v-model="viewMode"
            unelevated
            dense
            toggle-color="primary"
            color="grey-2"
            text-color="primary"
            :options="viewModeOptions"
          >
            <template #blocks>
              <q-icon name="grid_view" size="sm" />
              <q-tooltip>Блоки</q-tooltip>
            </template>
            <template #list>
              <q-icon name="view_agenda" size="sm" />
              <q-tooltip>Список</q-tooltip>
            </template>
          </q-btn-toggle>
        </div>

        <div
          v-if="typeOptions.length"
          class="artist-albums__filters q-mb-md"
        >
          <button
            type="button"
            class="artist-albums__type"
            :class="{ 'artist-albums__type--active': !selectedTypeIds.length }"
            @click="selectedTypeIds = []"
          >
            All
          </button>
          <button
            v-for="option in typeOptions"
            :key="option.value"
            type="button"
            class="artist-albums__type"
            :class="{ 'artist-albums__type--active': selectedTypeIds.includes(option.value) }"
            :aria-pressed="selectedTypeIds.includes(option.value)"
            @click="toggleType(option.value)"
          >
            {{ option.label }}
          </button>
        </div>

        <div
          ref="resultsEl"
          class="artist-albums__results"
        >
          <template v-if="filteredAlbums.length">
            <div
              v-if="!isList"
              class="artist-albums__grid"
            >
              <MusicAlbumCard
                v-for="album in filteredAlbums"
                :key="album.id"
                :album="album"
              />
            </div>
            <div
              v-else
              class="artist-albums__list"
            >
              <MusicAlbumRow
                v-for="album in filteredAlbums"
                :key="album.id"
                :album="album"
              />
            </div>
          </template>
          <div
            v-else
            class="text-grey-6"
          >
            Нет альбомов выбранного типа
          </div>
        </div>
      </div>
    </q-card-section>
  </q-card>
</template>

<script lang="ts" setup>
import { computed, nextTick, ref, watch } from 'vue'
import { artistApi } from 'src/api/requests/artistApi'
import { mapAlbumsResponse } from 'src/api/mappers/Music/album.mapper'
import { handleApiError } from 'src/utils/jsonapi'
import { useAlbumsViewMode } from 'src/composables/client/Music/useAlbumsViewMode'
import { AlbumsViewModeEnum } from 'src/enums/Music/AlbumsViewModeEnum'
import MusicAlbumCard from 'src/components/client/Music/MusicAlbumCard.vue'
import MusicAlbumRow from 'src/components/client/Music/MusicAlbumRow.vue'
import ArtistTabAlbumsSkeleton from 'src/components/client/Music/MusicArtistTabAlbumsSkeleton.vue'
import { IAlbum, IAlbumType } from 'src/types'

const props = defineProps<{
  artistId: string
}>()

const { viewMode } = useAlbumsViewMode()
const loading = ref(true)
const albums = ref<IAlbum[]>([])
const selectedTypeIds = ref<string[]>([])

const viewModeOptions = [
  { value: AlbumsViewModeEnum.BLOCKS, slot: 'blocks' },
  { value: AlbumsViewModeEnum.LIST, slot: 'list' }
]

const isList = computed(() => viewMode.value === AlbumsViewModeEnum.LIST)

const typeOptions = computed(() => {
  const byId = new Map<string, IAlbumType>()

  albums.value.forEach(album => {
    const type = album.album_type
    if (!type?.id || byId.has(type.id)) {
      return
    }
    byId.set(type.id, type)
  })

  const options = Array.from(byId.values())
    .sort((left, right) => left.label.localeCompare(right.label, 'ru'))
    .map(type => ({
      label: type.label,
      value: type.id
    }))

  return options
})

const resultsEl = ref<HTMLElement | null>(null)
let resultsAnimation: Animation | null = null

const toggleType = (typeId: string): void => {
  selectedTypeIds.value = selectedTypeIds.value.includes(typeId)
    ? selectedTypeIds.value.filter(id => id !== typeId)
    : [...selectedTypeIds.value, typeId]
}

const filteredAlbums = computed(() => {
  if (!selectedTypeIds.value.length) {
    return albums.value
  }

  const selected = new Set(selectedTypeIds.value)

  return albums.value.filter(album => {
    const typeId = album.album_type?.id
    return Boolean(typeId && selected.has(typeId))
  })
})

const getAlbums = async (id: string): Promise<void> => {
  loading.value = true

  try {
    const response = await artistApi.getArtistAlbums(id, { sort: '-date' })
    albums.value = mapAlbumsResponse(response)
    selectedTypeIds.value = []
  } catch (error) {
    handleApiError(error)
  } finally {
    loading.value = false
  }
}

watch(selectedTypeIds, async () => {
  const el = resultsEl.value
  if (!el || loading.value) {
    return
  }

  const from = el.getBoundingClientRect().height
  await nextTick()

  const to = el.scrollHeight
  if (Math.abs(from - to) < 1) {
    return
  }

  resultsAnimation?.cancel()
  el.style.overflow = 'hidden'
  const animation = el.animate(
    [
      { height: `${from}px`, opacity: 0.72 },
      { height: `${to}px`, opacity: 1 }
    ],
    { duration: 360, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' }
  )
  resultsAnimation = animation

  try {
    await animation.finished
  } catch {
    return
  }

  if (resultsAnimation === animation && resultsEl.value === el) {
    el.style.overflow = ''
    resultsAnimation = null
  }
}, { flush: 'pre' })

watch(() => props.artistId, (id) => {
  if (id) {
    void getAlbums(id)
  }
}, { immediate: true })
</script>

<style lang="scss" scoped>
.artist-albums {
  &__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }

  &__filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  &__type {
    min-height: 32px;
    padding: 0 12px;
    border: 1px solid rgba(108, 95, 252, 0.35);
    border-radius: 999px;
    background: #fff;
    color: #3d3a55;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;

    &--active {
      border-color: var(--q-primary);
      background: var(--q-primary);
      color: #fff;
    }
  }

  &__grid {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    align-content: flex-start;
    gap: 16px;
  }

  &__list {
    width: 100%;
    max-width: 720px;
  }
}

@media (min-width: 1024px) {
  .artist-albums__list {
    width: 50%;
    max-width: none;
  }
}
</style>
