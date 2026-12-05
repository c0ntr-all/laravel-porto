<template>
  <div>
    <div class="artist-tracks-toolbar q-mb-md">
      <q-input
        v-model="search"
        class="artist-tracks-toolbar__search"
        dense
        outlined
        clearable
        debounce="400"
        placeholder="Поиск трека"
      >
        <template #prepend>
          <q-icon name="search" />
        </template>
      </q-input>

      <div class="artist-tracks-toolbar__controls">
        <MusicTrackRateFilter
          class="artist-tracks-toolbar__rates"
          :model-value="catalog.artistTrackListRates"
          :show-label="false"
          inline
          @update:model-value="onRatesChange"
        />

        <q-btn-group class="artist-tracks-toolbar__sort" flat>
        <q-btn
          unelevated
          dense
          :color="isRateAsc ? 'primary' : 'grey-2'"
          :text-color="isRateAsc ? 'white' : 'grey-8'"
          icon="north"
          aria-label="Sort by rating, lowest first"
          @click="sortByRate(false)"
        >
          <q-tooltip>Rating: low → high</q-tooltip>
        </q-btn>
        <q-btn
          unelevated
          dense
          :color="isRateDesc ? 'primary' : 'grey-2'"
          :text-color="isRateDesc ? 'white' : 'grey-8'"
          icon="south"
          aria-label="Sort by rating, highest first"
          @click="sortByRate(true)"
        >
          <q-tooltip>Rating: high → low</q-tooltip>
        </q-btn>
        </q-btn-group>
      </div>
    </div>

    <MusicTracksListSkeleton v-if="catalog.isArtistTracksLoading"/>
    <q-card v-else class="q-mb-md" flat>
      <q-card-section v-if="catalog.artistTracks.length" class="q-pa-lg">
        <div class="tracks-list">
          <section
            v-for="group in trackGroups"
            :key="group.key"
            class="track-group"
          >
            <h3 class="track-group__title">{{ group.title }}</h3>
            <MusicTrackCard
              v-for="track in group.tracks"
              :key="track.id"
              :track="track"
              :actions="trackActions"
              show-tags
              @play="playTrack(track)"
            />
          </section>
        </div>

        <div
          v-if="catalog.artistTracksHasMore && !catalog.isArtistTracksLoadingMore"
          ref="sentinel"
          class="tracks-list-sentinel"
        />
        <div
          v-if="catalog.isArtistTracksLoadingMore"
          class="flex justify-center q-my-md"
        >
          <q-spinner color="primary" size="2em" />
        </div>
      </q-card-section>

      <AppNoResultsPlug
        v-else
        title="No tracks found"
        :body="search.trim()
          ? 'По этому запросу треков нет'
          : 'Try another rating filter or clear the filter'"
      />
    </q-card>
  </div>
</template>

<script lang="ts" setup>
import { computed, ref, watch } from 'vue'
import { useMusicCatalogStore } from 'src/stores/modules/musicCatalogStore'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import MusicTrackCard from 'src/components/client/Music/MusicTrackCard.vue'
import MusicTracksListSkeleton from 'src/components/client/Music/MusicTracksListSkeleton.vue'
import MusicTrackRateFilter from 'src/components/client/Music/MusicTrackRateFilter.vue'
import AppNoResultsPlug from 'src/components/default/AppNoResultsPlug.vue'
import { useScrollSentinel } from 'src/composables/useScrollSentinel'
import { albumYear } from 'src/utils/albumDate'
import { ITrack } from 'src/types'

const props = defineProps<{
  artistId: string
  artistName?: string
}>()

const catalog = useMusicCatalogStore()
const musicPlayer = useMusicPlayer()
const trackActions = ['addToPlaylist']
const search = ref(catalog.artistTrackListSearch)

const isRateAsc = computed(() => (
  catalog.artistTrackListSortField === 'rate' && !catalog.artistTrackListSortDesc
))

const isRateDesc = computed(() => (
  catalog.artistTrackListSortField === 'rate' && catalog.artistTrackListSortDesc
))

const trackGroups = computed(() => {
  const groups: Array<{ key: string, title: string, tracks: ITrack[] }> = []
  const index = new Map<string, { key: string, title: string, tracks: ITrack[] }>()

  catalog.artistTracks.forEach(track => {
    const key = track.album?.id ?? 'none'
    let group = index.get(key)
    if (!group) {
      group = { key, title: albumGroupTitle(track), tracks: [] }
      index.set(key, group)
      groups.push(group)
    }
    group.tracks.push(track)
  })

  return groups
})

const albumGroupTitle = (track: ITrack): string => {
  const album = track.album
  if (!album) {
    return 'Без альбома'
  }

  const typeSlug = (album.album_type?.slug || album.album_type?.name || '').toLowerCase()
  const typeLabel = album.album_type?.label || album.album_type?.name || ''
  const typeSuffix = typeSlug && typeSlug !== 'studio' && typeLabel ? `(${typeLabel})` : ''
  const year = albumYear(album.date)

  return year ? `${year} - ${album.name}${typeSuffix}` : `${album.name}${typeSuffix}`
}

const { sentinel } = useScrollSentinel(
  () => {
    void catalog.getArtistTracks(props.artistId, {
      append: true,
      fallbackArtist: props.artistName
    })
  },
  () => catalog.artistTracksHasMore &&
    !catalog.isArtistTracksLoading &&
    !catalog.isArtistTracksLoadingMore
)

const onRatesChange = (rates: number[]): void => {
  void catalog.getArtistTracks(props.artistId, {
    rates,
    fallbackArtist: props.artistName
  })
}

const sortByRate = (desc: boolean): void => {
  void catalog.getArtistTracks(props.artistId, {
    sortField: 'rate',
    sortDesc: desc,
    fallbackArtist: props.artistName
  })
}

const playTrack = (track: ITrack) => {
  musicPlayer.toggleTrack(track, catalog.artistTracks)
}

watch(() => props.artistId, () => {
  if (search.value) {
    search.value = ''
    return
  }

  void catalog.getArtistTracks(props.artistId, {
    search: '',
    fallbackArtist: props.artistName
  })
}, { immediate: true })

watch(search, (value) => {
  void catalog.getArtistTracks(props.artistId, {
    search: value.trim(),
    fallbackArtist: props.artistName
  })
})
</script>

<style lang="scss" scoped>
.artist-tracks-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px 12px;
  padding: 10px 12px;
  border-radius: 10px;
  background: rgba(0, 0, 0, 0.03);

  &__search {
    flex: 1 1 220px;
    min-width: 180px;
  }

  &__controls {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
  }

  &__rates {
    flex: 0 0 auto;
  }

  &__sort {
    flex: 0 0 auto;
    border-radius: 8px;
    overflow: hidden;

    :deep(.q-btn) {
      min-width: 36px;
      padding: 0 8px;
    }
  }
}

@media (max-width: 599px) {
  .artist-tracks-toolbar {
    &__controls {
      margin-left: 0;
    }
  }
}

.tracks-list {
  display: flex;
  flex-direction: column;
}

.tracks-list-sentinel {
  width: 100%;
  height: 1px;
}

.track-group {
  & + & {
    margin-top: 22px;
  }

  &__title {
    margin: 0 0 10px;
    padding-bottom: 6px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.08);
    font-size: 0.95rem;
    font-weight: 600;
  }
}
</style>
