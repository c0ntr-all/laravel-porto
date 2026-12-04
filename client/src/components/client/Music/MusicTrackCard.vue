<template>
  <div
    class="music-track rounded-borders"
    :class="{
      'music-track--active': isCurrent,
      'music-track--with-add': canAddToThisPlaylist,
      'music-track--with-tags': showTags
    }"
  >
    <div class="music-track__main">
      <div class="music-track__left" @click="handlePlay">
        <div class="music-track-cover q-mr-md">
          <q-img
            v-if="track.image"
            :src="track.image"
            class="music-track-cover__image"
            :alt="track.name"
          />
          <div class="music-track-cover__overlay">
            <div class="music-track-cover__play-icon">
              <q-spinner-audio
                v-if="isPlaying"
                size="1rem"
                color="white"
              />
              <div class="text-white" v-else>....</div>
            </div>
          </div>
          <q-icon
            class="music-track-cover__status-icon"
            size="xs"
            :name="isPlaying ? 'pause' : 'play_arrow'"
            flat
            round
            dense
          />
        </div>
        <div class="music-track__info">
          <div class="music-track__title">
            <router-link
              class="music-track__name music-track__name-link"
              :to="trackDialogTo"
              @click.stop
            >
              <MusicTrackName :name="track.name" :credits="track.credits" />
            </router-link>
            <div class="music-track__artist">
              <template v-if="trackArtists.length">
                <template v-for="(artist, index) in trackArtists" :key="artist.id">
                  <router-link
                    class="music-track__artist-link"
                    :to="{ name: 'artist-albums', params: { id: artist.id } }"
                    @click.stop
                  >{{ artist.name }}</router-link>
                  <span v-if="index < trackArtists.length - 1"> • </span>
                </template>
              </template>
              <template v-else>{{ trackArtist }}</template>
            </div>
          </div>
          <div
            v-if="isCurrent"
            class="music-track__seek"
            @click.stop
            @pointerdown.stop
          >
            <AppSlider
              v-model="seekProgress"
              compact
              only-drop
              :disable="musicPlayer.duration <= 0"
              :buffered="musicPlayer.bufferedPercents"
            />
          </div>
        </div>
      </div>
      <div class="music-track__right">
        <div class="music-track__rate q-gutter-y-md">
          <q-rating
            v-model="track.rate"
            @update:model-value="rateTrack"
            :max="5"
            size="1.5em"
            color="amber"
            icon="star_border"
            icon-selected="star"
          />
        </div>
        <div class="music-track__end-column">
          <div class="music-track__time">
            {{ track.duration }}
          </div>
          <q-btn
            v-if="canAddToPlaylist"
            class="music-track__action"
            icon="playlist_add"
            color="grey-7"
            round
            flat
            dense
            @click.stop="handleFunction('addToPlaylist')"
          >
            <q-tooltip>Add to playlist</q-tooltip>
          </q-btn>
          <q-btn
            v-if="canAddToThisPlaylist"
            class="music-track__action"
            :icon="inPlaylist ? 'done' : 'add'"
            :color="inPlaylist ? 'positive' : 'primary'"
            :disable="inPlaylist"
            :loading="adding"
            round
            flat
            dense
            @click.stop="handleFunction('addToThisPlaylist')"
          >
            <q-tooltip>
              {{ inPlaylist ? 'Already in playlist' : 'Add to playlist' }}
            </q-tooltip>
          </q-btn>
          <q-btn
            v-if="canDeleteFromPlaylist"
            class="music-track__action"
            icon="delete"
            color="grey-7"
            round
            flat
            dense
            @click.stop="handleFunction('deleteTrackFromPlaylist')"
          >
            <q-tooltip>Remove from playlist</q-tooltip>
          </q-btn>
        </div>
      </div>
    </div>
    <div
      v-if="showTags"
      class="music-track__tags"
      @click.stop
    >
      <q-chip
        v-for="tag in trackTags"
        :key="tag.id"
        class="music-track__tag"
        size="sm"
        color="primary"
        text-color="primary"
        outline
        dense
      >
        {{ tag.name }}
      </q-chip>
    </div>
  </div>
  <q-dialog v-model="showPlaylistModal" @show="initPlaylistDialog">
    <q-card class="playlist-modal">
      <q-card-section class="flex justify-between">
        <div class="text-h6">Add to playlist</div>
        <q-btn @click="showPlaylistModal = false" icon="close" size="md" flat rounded dense/>
      </q-card-section>

      <q-separator/>

      <q-card-section>
        <q-input
          v-model="playlistSearch"
          type="search"
          label="Search playlist"
          filled
          dense
        >
          <template v-slot:append>
            <q-btn
              v-if="playlistSearch.length"
              @click="playlistSearch = ''"
              icon="close"
              flat
              rounded
              dense
            />
            <q-icon name="search"/>
          </template>
        </q-input>
      </q-card-section>

      <q-separator/>

      <q-card-section>
        <div class="playlists-list">
          <q-checkbox
            v-for="item in filteredPlaylists"
            :key="item.id"
            v-model="selectedPlaylistsIds"
            class="playlist-item"
            :label="item.name"
            :val="item.id"
            color="primary"
            left-label
            dense
          />
        </div>
      </q-card-section>

      <q-separator/>

      <q-card-section class="flex justify-end">
        <q-btn class="q-px-sm q-mr-md" @click="showPlaylistModal = false" dense flat>Cancel</q-btn>
        <q-btn @click="syncPlaylists" class="q-px-md" color="primary" dense>Save</q-btn>
      </q-card-section>
      <q-inner-loading :showing="playlistsLoading">
        <q-spinner-gears size="50px" color="primary"/>
      </q-inner-loading>
    </q-card>
  </q-dialog>
</template>
<script lang="ts" setup>
import { ref, computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useMusicPlayer } from 'src/stores/modules/musicPlayer'
import { getIncluded, handleApiError, handleApiSuccess } from 'src/utils/jsonapi'
import { api } from 'src/boot/axios'
import { ITrack } from 'src/types'
import { formatTrackArtist, listTrackArtists } from 'src/api/mappers/Music/track.mapper'
import MusicTrackName from 'src/components/client/Music/MusicTrackName.vue'
import AppSlider from 'src/components/default/AppSlider.vue'

interface PlaylistTrack {
  id: string
  name: string
  image: string
}

interface Playlist {
  id: string
  name: string,
  relationships: {
    tracks: {
      data: PlaylistTrack[]
    }
  }
}

interface ApiResponseTrack {
  type: string
  id: string
  attributes: {
    name: string,
    image: string,
  }
}

interface ApiResponsePlaylist {
  type: string
  id: string
  attributes: {
    name: string,
    description: string | null,
    image: string,
    created_at: string
  }
  relationships: {
    tracks: {
      data: ApiResponseTrack[]
    }
  }
}

interface GetPlaylistsApiResponse {
  data: ApiResponsePlaylist[],
  included: ApiResponseTrack[],
  meta: {
    playlists_count: number
  }
}

const emit = defineEmits<{
  play: []
  remove: [id: string]
  add: [track: ITrack]
  rate: [payload: { id: string; rate: number }]
}>()
const props = withDefaults(defineProps<{
  track: ITrack
  actions?: string[]
  playlistId?: string
  inPlaylist?: boolean
  adding?: boolean
  showTags?: boolean
}>(), {
  showTags: false
})
const route = useRoute()
const musicPlayer = useMusicPlayer()
const trackDialogTo = computed(() => {
  if (route.name === 'music-track') {
    return { name: 'music-track', params: { id: props.track.id } }
  }

  return {
    name: route.name ?? 'music-tracks',
    params: route.params,
    query: {
      ...route.query,
      track: props.track.id
    }
  }
})
const isCurrent = computed(() => musicPlayer.isCurrentTrack(props.track.id))
const isPlaying = computed(() => isCurrent.value && musicPlayer.isPlaying)
const trackArtists = computed(() => listTrackArtists(props.track))
const trackArtist = computed(() => formatTrackArtist(props.track) || 'Unknown artist')
const trackTags = computed(() => props.track.tags ?? [])
const seekProgress = computed({
  get: () => musicPlayer.progress,
  set: value => musicPlayer.seekToProgress(value)
})

const initialRate = musicPlayer.getTrackRate(props.track.id)
const track = ref<ITrack>({
  ...props.track,
  rate: initialRate ?? props.track.rate ?? 0
})
const showPlaylistModal = ref(false)
const playlists = ref<Playlist[]>([])
const playlistsLoading = ref(false)
const filteredPlaylists = ref<Playlist[]>([])
const playlistSearch = ref('')
const selectedPlaylistsIds = ref<string[]>([])

const canAddToPlaylist = computed(() => (
  Boolean(props.actions?.includes('addToPlaylist'))
))

const canAddToThisPlaylist = computed(() => (
  Boolean(props.actions?.includes('addToThisPlaylist'))
))

const canDeleteFromPlaylist = computed(() => (
  Boolean(props.actions?.includes('deleteTrackFromPlaylist'))
))

const applyRate = (rate: number): void => {
  if (track.value.rate === rate) {
    return
  }

  track.value.rate = rate
}

watch(() => props.track.rate, (rate) => {
  if (rate !== undefined && rate !== null) {
    applyRate(rate)
  }
})

watch(
  () => musicPlayer.getTrackRate(props.track.id),
  (rate) => {
    if (rate !== null) {
      applyRate(rate)
    }
  }
)

const rateTrack = async (value: number): Promise<void> => {
  const previousRate = track.value.rate ?? 0
  track.value.rate = value

  try {
    const response = await api.post(`v1/music/tracks/${track.value.id}/rate`, {
      rate: value
    })
    musicPlayer.setTrackRate(track.value.id, value)
    emit('rate', { id: track.value.id, rate: value })
    handleApiSuccess(response.data)
  } catch (error) {
    track.value.rate = previousRate
    musicPlayer.setTrackRate(track.value.id, previousRate)
    handleApiError(error)
  }
}

const initPlaylistDialog = async (): Promise<void> => {
  playlistsLoading.value = true

  await api.get<GetPlaylistsApiResponse>('v1/music/playlists?include=tracks')
    .then(response => {
      const playlistsList = response.data.data.map(item => {
        const tracks = getIncluded<PlaylistTrack>('tracks', item.relationships, response.data.included) as { data: PlaylistTrack[] }
        if (tracks.data.find((track: PlaylistTrack) => track?.id === props.track.id) && !selectedPlaylistsIds.value.includes(item.id)) {
          selectedPlaylistsIds.value.push(item.id)
        }

        return {
          id: item.id,
          name: item.attributes.name,
          relationships: {
            tracks: {
              data: tracks.data
            }
          }
        }
      })

      playlists.value = playlistsList
      filteredPlaylists.value = playlistsList
    }).catch(error => {
      handleApiError(error)
    }).finally(() => {
      playlistsLoading.value = false
    })
}

const handleFunction = (actionName: string) => {
  switch (actionName) {
    case 'addToPlaylist':
      showPlaylistModal.value = true
      break

    case 'addToThisPlaylist':
      if (!props.inPlaylist) {
        emit('add', track.value)
      }
      break

    case 'deleteTrackFromPlaylist':
      deleteTrackFromPlaylist()
      break
  }
}

const syncPlaylists = async (): Promise<void> => {
  await api.put(`v1/music/tracks/${track.value.id}/playlists`, {
    playlist_ids: selectedPlaylistsIds.value
  }).then(response => {
    handleApiSuccess(response.data)
  }).catch(error => {
    handleApiError(error)
  }).finally(() => {
    showPlaylistModal.value = false
  })
}

const deleteTrackFromPlaylist = async (): Promise<void> => {
  await api.delete(`v1/music/playlists/${props.playlistId}/tracks/${track.value.id}`)
    .then(response => {
      emit('remove', track.value.id)
      handleApiSuccess(response.data)
    }).catch(error => {
      handleApiError(error)
    })
}

const handlePlay = () => {
  emit('play')
}

watch(playlistSearch, (value) => {
  filteredPlaylists.value = playlists.value.filter(item =>
    item.name.toLowerCase().includes(value.toLowerCase())
  )
})
</script>

<style lang="scss" scoped>
.music-track {
  position: relative;
  display: flex;
  flex-wrap: nowrap;
  align-items: stretch;
  min-height: 48px;

  &__main {
    display: flex;
    flex: 1 1 auto;
    align-items: stretch;
    min-width: 0;
    width: 100%;
    padding-right: 8px;
  }

  &__left {
    display: flex;
    align-items: stretch;
    flex-grow: 1;
    flex-shrink: 1;
    min-width: 0;
    overflow: hidden;
  }

  &__right {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-shrink: 0;
  }

  &__tags {
    display: flex;
    flex: 1 1 180px;
    flex-wrap: wrap;
    align-content: center;
    align-items: center;
    gap: 4px;
    min-width: 0;
    padding: 6px 12px;
  }

  &__tag {
    max-width: 100%;

    :deep(.q-chip__content) {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
  }

  &--with-tags {
    .music-track__main {
      flex: 0 1 700px;
      max-width: 700px;
      border-right: 1px solid #ccc;
    }
  }

  &-cover {
    display: flex;
    position: relative;
    justify-content: center;
    align-items: center;
    align-self: center;
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    margin: 4px;
    border-radius: 8px;
    background: #ccc;

    &__image {
      border-radius: 8px;
    }

    &__status-icon {
      display: none;
      position: absolute;
      padding: 4px;
      background: #fff;
      border-radius: 50%;
    }

    &__play-icon {
      width: 100%;
      height: 100%;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    &__overlay {
      display: none;
      position: absolute;
      width: 100%;
      height: 100%;
      border-radius: 8px;
      background-color: rgba(0, 0, 0, .5);
    }
  }

  &__artist {
    font-size: 12.5px;
    line-height: 16px;
    font-weight: bold;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  &__artist-link {
    color: inherit;
    text-decoration: none;

    &:hover {
      text-decoration: underline;
    }
  }

  &__info {
    position: relative;
    display: flex;
    flex: 0 1 auto;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
    max-width: 100%;
    width: 100%;
    min-height: 48px;
    margin: 0 4px;
    overflow: hidden;
  }

  &__title {
    white-space: nowrap;
    overflow: hidden;
    transition: transform 0.16s ease;
  }

  &__name {
    font-size: 12.5px;
    line-height: 16px;
    text-overflow: ellipsis;
    overflow: hidden;
  }

  &__name-link {
    display: block;
    color: inherit;
    text-decoration: none;

    &:hover {
      text-decoration: underline;
    }
  }

  &__seek {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.16s ease;
  }

  &__rate {
    margin-right: 1rem;
  }

  &__end-column {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 2px;
    height: 48px;
  }

  &__action {
    flex-shrink: 0;
  }

  &__time {
    flex-shrink: 0;
    color: #818c99;
    cursor: pointer;
    font-size: 12px;
    min-width: 3em;
    text-align: right;
  }

  &--active,
  &:hover {
    cursor: pointer;
    background-color: rgba(174, 183, 194, 0.12);

    .music-track-cover__overlay {
      display: block;
    }
  }

  &--active:hover {
    .music-track__title {
      transform: translateY(-3px);
    }

    .music-track__seek {
      opacity: 1;
      pointer-events: auto;
    }
  }

  &:hover {
    .music-track-cover__status-icon {
      display: flex;
    }
  }
}

.playlist-modal {
  width: 768px;
  max-width: 80vw;
}

.playlists-list {
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  height: 60vh;

  .playlist-item {
    display: flex;
    justify-content: space-between;
    padding: 1rem;

    &:not(:last-child) {
      border-bottom: 1px solid rgba(0, 0, 0, 0.12);
    }

    &:hover {
      cursor: pointer;
      background: rgba(0, 0, 0, 0.05);
    }
  }
}
</style>
