<template>
  <div class="q-pa-lg">
    <div class="tracks-list q-gutter-xs q-pr-lg">
      <MusicTrackCard
        v-for="track in albumTracks"
        :key="track.id"
        :track="track"
        :actions="albumActions"
        @play="initPlay(track)"
        @remove="removeTrackFromList"
        @rate="onRate"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import MusicTrackCard from 'src/components/client/Music/MusicTrackCard.vue'
import { ITrack } from 'src/types'

interface Props {
  tracks?: {
    data: ITrack[]
  }
}

const props = withDefaults(defineProps<Props>(), {
  tracks: () => ({
    data: [] as ITrack[]
  })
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
  max-width: 700px;
  border-right: 1px solid #ccc;
}
</style>
