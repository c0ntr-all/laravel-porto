<template>
  <div class="q-pa-lg">
    <div class="tracks-list">
      <section
        v-for="group in trackGroups"
        :key="group.key"
        class="tracks-list__disc"
      >
        <div v-if="showDiscHeaders" class="tracks-list__disc-title">
          {{ group.label }}
        </div>
        <MusicTrackCard
          v-for="track in group.tracks"
          :key="track.id"
          :track="track"
          :actions="albumActions"
          show-tags
          @play="initPlay(track)"
          @remove="removeTrackFromList"
          @rate="onRate"
        />
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import MusicTrackCard from 'src/components/client/Music/MusicTrackCard.vue'
import { ITrack } from 'src/types'

interface AlbumDisc {
  number: number
  name: string
}

interface Props {
  tracks?: {
    data: ITrack[]
  }
  discs?: AlbumDisc[]
}

const props = withDefaults(defineProps<Props>(), {
  tracks: () => ({
    data: [] as ITrack[]
  }),
  discs: () => []
})
const musicPlayer = useMusicPlayer()
const albumActions = ['addToPlaylist']
const albumTracks = ref<ITrack[]>([])

const syncTracks = (items: ITrack[]): void => {
  albumTracks.value = items.map(track => {
    const playerRate = musicPlayer.getTrackRate(track.id)

    return {
      ...track,
      rate: playerRate ?? track.rate ?? 0
    }
  })
}

const initPlay = (track: ITrack) => {
  musicPlayer.toggleTrack(track, albumTracks.value)
}

const removeTrackFromList = (trackId: string) => {
  const index = albumTracks.value.findIndex(item => item.id === trackId)
  if (index !== -1) {
    albumTracks.value.splice(index, 1)
  }
}

const discKey = (track: ITrack): string => {
  const value = track.cd == null ? '' : String(track.cd).trim()

  return value || '1'
}

const discLabel = (key: string): string => {
  const match = props.discs.find(disc => String(disc.number) === key)
  const name = match?.name?.trim()

  return name || `CD ${key}`
}

const trackGroups = computed(() => {
  const groups = new Map<string, ITrack[]>()

  albumTracks.value.forEach(track => {
    const key = discKey(track)
    const items = groups.get(key) ?? []
    items.push(track)
    groups.set(key, items)
  })

  return Array.from(groups.entries())
    .sort(([left], [right]) => left.localeCompare(right, undefined, { numeric: true }))
    .map(([key, tracks]) => ({
      key,
      label: discLabel(key),
      tracks
    }))
})

const showDiscHeaders = computed(() => trackGroups.value.length > 1)

const onRate = (payload: { id: string; rate: number }) => {
  const item = albumTracks.value.find(track => track.id === payload.id)
  if (item) {
    item.rate = payload.rate
  }
}

watch(
  () => props.tracks.data,
  (items) => {
    syncTracks(items ?? [])
  },
  { immediate: true, deep: true }
)
</script>

<style lang="scss" scoped>
.tracks-list {
  display: flex;
  flex-direction: column;

  &__disc-title {
    margin: 1.25rem 0 0.35rem;
    font-size: 0.95rem;
    font-weight: 600;
    color: #555;
  }

  &__disc:first-child &__disc-title {
    margin-top: 0;
  }
}
</style>
